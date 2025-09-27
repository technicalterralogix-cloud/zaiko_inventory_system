<?php
if (isset($_GET['session_id'])) { session_id($_GET['session_id']); }
session_start();
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Invalid request method.";
    header("Location: delivery_receipt.php");
    exit;
}
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid security token.";
    header("Location: delivery_receipt.php");
    exit;
}

$delivery_number = (int)$_POST['delivery_number'];
$client = trim($_POST['client']);
$project = trim($_POST['project']);
$location = trim($_POST['location']);
$date = $_POST['date'];
$received_by = trim($_POST['received_by']);
$prepared_by = $_SESSION['user_id'];
$items = $_POST['items'] ?? [];
$po_id = !empty($_POST['po_id']) ? (int)$_POST['po_id'] : null;

if (empty($client) || empty($items)) {
    $_SESSION['error'] = "Client and at least one item are required.";
    header("Location: delivery_receipt.php");
    exit;
}

$conn->begin_transaction();
try {
    $receipt_number_text = 'DR-' . date('Ymd') . '-' . $delivery_number;
    $stmt = $conn->prepare("INSERT INTO delivery_receipts (receipt_number, delivery_number, client, project, location, date, prepared_by, received_by, material_request_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissssis", $receipt_number_text, $delivery_number, $client, $project, $location, $date, $prepared_by, $received_by, $po_id);
    $stmt->execute();
    $stmt->close();

    $aggregated_items = [];
    foreach ($items as $item) {
        $item_id = (int)$item['item_id'];
        $delivered_qty = (float)($item['delivered'] ?? 0);
        if ($delivered_qty <= 0) continue;

        if (isset($aggregated_items[$item_id])) {
            $aggregated_items[$item_id]['delivered'] += $delivered_qty;
            if (!empty($item['serial_number'])) {
                if (empty($aggregated_items[$item_id]['serial_number'])) {
                    $aggregated_items[$item_id]['serial_number'] = $item['serial_number'];
                } else {
                    $aggregated_items[$item_id]['serial_number'] .= ', ' . $item['serial_number'];
                }
            }
        } else {
            $aggregated_items[$item_id] = [
                'item_id' => $item_id,
                'delivered' => $delivered_qty,
                'serial_number' => $item['serial_number'] ?? ''
            ];
        }
    }

    foreach ($aggregated_items as $item) {
        $delivered_qty = (float)($item['delivered'] ?? 0);
        $item_id = (int)$item['item_id'];

        $stmt_item = $conn->prepare("INSERT INTO delivered_items (delivery_number, item_id, item_description, serial_number, delivered, unit_price) SELECT ?, ?, name, ?, ?, unit_price FROM master_items WHERE id = ?");
        $stmt_item->bind_param("iisdi", $delivery_number, $item_id, $item['serial_number'], $delivered_qty, $item_id);
        $stmt_item->execute();
        $stmt_item->close();

        // Deduct from inventory
        $stmt_stock = $conn->prepare("UPDATE items SET quantity = quantity - ? WHERE master_item_id = ?");
        $stmt_stock->bind_param("di", $delivered_qty, $item_id);
        $stmt_stock->execute();
        $stmt_stock->close();

        // Deduct from master_items
        $stmt_master_stock = $conn->prepare("UPDATE master_items SET quantity = quantity - ? WHERE id = ?");
        $stmt_master_stock->bind_param("di", $delivered_qty, $item_id);
        $stmt_master_stock->execute();
        $stmt_master_stock->close();

        // Log the movement
        log_inventory_movement($conn, $item_id, 'out', $delivered_qty, 'delivery', $delivery_number, $prepared_by);
    }

    $conn->commit();
    $_SESSION['success'] = "Delivery Receipt #{$delivery_number} created successfully.";
    header("Location: delivery_history.php");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Error saving receipt: " . $e->getMessage();
    header("Location: delivery_receipt.php");
    exit;
}
?>