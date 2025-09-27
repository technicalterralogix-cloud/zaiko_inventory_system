<?php
// --- SESSION ID WORKAROUND ---
if (isset($_GET['session_id'])) {
    session_id($_GET['session_id']);
}
session_start();

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/is_admin.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

// --- (Security and initial validation checks are unchanged) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']) || !isset($_POST['po_id'])) {
    $_SESSION['error'] = "Invalid Request.";
    header("Location: purchase_orders.php");
    exit;
}

$po_id = (int)$_POST['po_id'];
$received_date_str = $_POST['received_date'] ?? date('Y-m-d');
$receiving_notes = trim($_POST['receiving_notes'] ?? null);
$received_by_user_id = (int)($_SESSION['user_id']);
$sales_invoice_no = trim($_POST['sales_invoice_no'] ?? '');
$submitted_items = $_POST['items'] ?? [];
$at_least_one_item_received_this_time = false;

// Check if at least one item has a quantity greater than 0
foreach ($submitted_items as $item_data) {
    if ((float)($item_data['qty_receiving_now'] ?? 0) > 0) {
        $at_least_one_item_received_this_time = true;
        break;
    }
}
if (!$at_least_one_item_received_this_time) {
    $_SESSION['error'] = "No quantities were entered.";
    header("Location: purchase_orders.php");
    exit;
}

$conn->begin_transaction();
try {
    foreach ($submitted_items as $po_item_id_key => $item_data) {
        $po_item_id = (int)$po_item_id_key;
        $qty_receiving_now = (float)($item_data['qty_receiving_now'] ?? 0);
        
        if ($qty_receiving_now <= 0) continue;

        $master_item_id = (int)$item_data['master_item_id'];

        // --- ## START OF THE CRITICAL FIX ## ---
        // This is the advanced logic to handle inventory creation and updates.

        // First, check if the item exists in the `items` table.
        $item_in_stock_id = null;
        $stmt_check = $conn->prepare("SELECT id FROM items WHERE master_item_id = ?");
        $stmt_check->bind_param("i", $master_item_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        if ($result->num_rows > 0) {
            $item_in_stock_id = $result->fetch_assoc()['id'];
        }
        $stmt_check->close();
        
        if ($item_in_stock_id) {
            // If it exists, UPDATE its quantity.
            $stmt_update_stock = $conn->prepare("UPDATE items SET quantity = quantity + ? WHERE id = ?");
            $stmt_update_stock->bind_param("di", $qty_receiving_now, $item_in_stock_id);
            $stmt_update_stock->execute();
            $stmt_update_stock->close();
        } else {
            // If it does NOT exist, INSERT it into the `items` table by copying from `master_items`.
            $stmt_fetch_master = $conn->prepare("SELECT * FROM master_items WHERE id = ?");
            $stmt_fetch_master->bind_param("i", $master_item_id);
            $stmt_fetch_master->execute();
            $master_item_data = $stmt_fetch_master->get_result()->fetch_assoc();
            $stmt_fetch_master->close();

            if (!$master_item_data) throw new Exception("Master Item ID {$master_item_id} not found.");
            
            // Prepare data with defaults for NOT NULL columns
            $price_taxed = $master_item_data['price_taxed'] ?? 0.00;
            $price_nontaxed = $master_item_data['price_nontaxed'] ?? 0.00;
            $unit_price = $master_item_data['unit_price'] ?? 0.00;
            $taxable = $master_item_data['taxable'] ?? 0;
            $min_stock_level = $master_item_data['min_stock_level'] ?? 0;

            $stmt_insert_item = $conn->prepare("INSERT INTO items (master_item_id, name, description, sku, unit, quantity, min_stock_level, unit_price, price_taxed, price_nontaxed, taxable) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_insert_item->bind_param(
                "issssiddddi",
                $master_item_id,
                $master_item_data['name'], $master_item_data['description'], $master_item_data['sku'], $master_item_data['unit'],
                $qty_receiving_now,
                $min_stock_level, $unit_price, $price_taxed,
                $price_nontaxed, $taxable
            );
            $stmt_insert_item->execute();
            $item_in_stock_id = $conn->insert_id; // Get the ID of the newly created item
            $stmt_insert_item->close();
        }

        // Now that we are sure an item exists in the `items` table, we can safely log the movement.
        log_inventory_movement($conn, $item_in_stock_id, 'in', $qty_receiving_now, 'delivery', $po_id, $received_by_user_id);
        
        // --- ## END OF THE CRITICAL FIX ## ---

        // Update the received quantity on the PO line item (this part is correct)
        $stmt_update_poi = $conn->prepare("UPDATE purchase_order_items SET quantity_received = quantity_received + ? WHERE id = ?");
        $stmt_update_poi->bind_param("di", $qty_receiving_now, $po_item_id);
        $stmt_update_poi->execute();
        $stmt_update_poi->close();
    }

    // --- (The rest of the logic to update PO status is unchanged and correct) ---
    $stmt_check_all_received = $conn->prepare("SELECT SUM(quantity) as total_ordered, SUM(quantity_received) as total_received FROM purchase_order_items WHERE order_id = ?");
    $stmt_check_all_received->bind_param("i", $po_id);
    $stmt_check_all_received->execute();
    $po_totals = $stmt_check_all_received->get_result()->fetch_assoc();
    $stmt_check_all_received->close();

    $new_po_status = ((float)$po_totals['total_received'] >= (float)$po_totals['total_ordered']) ? 'fully_received' : 'partially_received';

    $appended_note = "\nReceived on {$received_date_str} by user ID {$received_by_user_id}. Notes: {$receiving_notes}";
    $stmt_update_po_status = $conn->prepare("UPDATE purchase_orders SET status = ?, notes = CONCAT(COALESCE(notes,''), ?), sales_invoice_no = ? WHERE id = ?");
    $stmt_update_po_status->bind_param("sssi", $new_po_status, $appended_note, $sales_invoice_no, $po_id);
    $stmt_update_po_status->execute();
    $stmt_update_po_status->close();

    $conn->commit();
    $_SESSION['success'] = "Goods for PO #{$po_id} received and inventory updated successfully.";

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Error processing receipt: " . $e->getMessage();
}

header("Location: purchase_orders.php");
exit;
?>