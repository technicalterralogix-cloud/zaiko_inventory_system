<?php
// --- SESSION ID WORKAROUND ---
// This forces PHP to use the session ID passed from the previous page.
if (isset($_GET['session_id'])) {
    session_id($_GET['session_id']);
}

// This MUST be the very first line of the file, with no spaces or characters before it.
session_start();

// Use __DIR__ to ensure file paths are always correct
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php'; // Checks if $_SESSION['user_id'] is set
require_once __DIR__ . '/includes/is_admin.php'; // Checks if the user role is 'admin'

// --- Security Checks ---

// 1. Verify the request is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Invalid request method.";
    header("Location: materials_request_admin.php");
    exit();
}

// 2. Verify the CSRF token to prevent cross-site request forgery
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid security token.";
    header("Location: materials_request_admin.php");
    exit();
}

// 3. Verify the request ID is present
if (!isset($_POST['request_id'])) {
    $_SESSION['error'] = "Invalid request ID.";
    header("Location: materials_request_admin.php");
    exit();
}

$request_id = intval($_POST['request_id']);

// --- Database Update Logic ---

// Start a transaction for data safety. All queries must succeed, or none will.
$conn->begin_transaction();

try {
    // Process all submitted items
    if (isset($_POST['items'])) {
        foreach ($_POST['items'] as $item_data) {
            $item_id = intval($item_data['id']); // This is the ID from the `materials_request_items` table
            $quantity = floatval($item_data['quantity']);
            $price = floatval($item_data['price']);
            $taxable = isset($item_data['taxable']) ? 1 : 0;

            // --- Case 1: Item is marked for deletion ---
            if (isset($item_data['delete']) && $item_data['delete'] == '1') {
                $stmt_delete = $conn->prepare("DELETE FROM materials_request_items WHERE id = ? AND request_id = ?");
                $stmt_delete->bind_param("ii", $item_id, $request_id);
                $stmt_delete->execute();
                $stmt_delete->close();
            } 
            // --- Case 2: Item already exists and needs to be updated ---
            elseif ($item_id > 0) {
                $stmt_update = $conn->prepare("UPDATE materials_request_items SET quantity = ?, price = ?, taxable = ? WHERE id = ? AND request_id = ?");
                $stmt_update->bind_param("ddiii", $quantity, $price, $taxable, $item_id, $request_id);
                $stmt_update->execute();
                $stmt_update->close();
            }
            // --- Case 3: Item is new and needs to be inserted ---
            else {
                $master_item_id = intval($item_data['master_item_id']);
                $stmt_insert = $conn->prepare(
                    "INSERT INTO materials_request_items (request_id, master_item_id, name, description, sku, unit, quantity, price, taxable) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt_insert->bind_param(
                    "iissssddi", 
                    $request_id, 
                    $master_item_id, 
                    $item_data['name'], 
                    $item_data['description'], 
                    $item_data['sku'], 
                    $item_data['unit'], 
                    $quantity, 
                    $price, 
                    $taxable
                );
                $stmt_insert->execute();
                $stmt_insert->close();
            }
        }
    }

    // --- Recalculate and update the grand totals for the request ---
    $stmt_recalc = $conn->prepare("SELECT quantity, price, taxable FROM materials_request_items WHERE request_id = ?");
    $stmt_recalc->bind_param("i", $request_id);
    $stmt_recalc->execute();
    $result = $stmt_recalc->get_result();
    
    $total_nontaxed = 0;
    $total_tax = 0;

    while ($item = $result->fetch_assoc()) {
        $subtotal = $item['quantity'] * $item['price'];
        if ($item['taxable'] == 1) {
            // Price is the base, tax is calculated from it
            $total_nontaxed += $subtotal;
            $total_tax += $subtotal * 0.12; 
        } else {
            // If not taxable, the full amount goes to non-taxed
            $total_nontaxed += $subtotal;
        }
    }
    $stmt_recalc->close();
    
    $grand_total = $total_nontaxed + $total_tax;

    // Finally, update the main request record with the new totals
    $stmt_update_req = $conn->prepare("UPDATE materials_requests SET total_amount_nontaxed = ?, total_tax_amount = ?, grand_total_amount = ? WHERE id = ?");
    $stmt_update_req->bind_param("dddi", $total_nontaxed, $total_tax, $grand_total, $request_id);
    $stmt_update_req->execute();
    $stmt_update_req->close();

    // If all queries were successful, commit the changes to the database
    $conn->commit();
    $_SESSION['success'] = "Request #{$request_id} has been updated successfully. ✅";

} catch (Exception $e) {
    // If any query failed, roll back all changes
    $conn->rollback();
    $_SESSION['error'] = "An error occurred while updating the request: " . $e->getMessage();
}

header("Location: materials_request_admin.php");
exit();
?>