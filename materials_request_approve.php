<?php

require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/is_admin.php';

if (!isset($_POST['id'], $_POST['action'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: materials_request_admin.php");
    exit();
}

if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid security token.";
    header("Location: materials_request_admin.php");
    exit();
}

$request_id = (int)$_POST['id'];
$action = $_POST['action'];
$processed_by = (int)$_SESSION['user_id'];

$conn->begin_transaction();

try {
    if ($action === 'approve') {
        $req_stmt = $conn->prepare("SELECT * FROM materials_requests WHERE id = ? AND status = 'pending'");
        $req_stmt->bind_param("i", $request_id);
        $req_stmt->execute();
        $request_data = $req_stmt->get_result()->fetch_assoc();
        $req_stmt->close();

        if (!$request_data) {
            throw new Exception("Request not found or is not pending.");
        }

        $po_stmt = $conn->prepare("INSERT INTO purchase_orders (request_id, supplier_id, order_date, status, created_by) VALUES (?, ?, ?, 'pending', ?)");
        $order_date = date('Y-m-d');
        $po_stmt->bind_param("iisi", $request_id, $request_data['supplier_id'], $order_date, $processed_by);
        $po_stmt->execute();
        $po_id = $conn->insert_id;
        $po_stmt->close();

        $items_stmt = $conn->prepare("SELECT * FROM materials_request_items WHERE request_id = ?");
        $items_stmt->bind_param("i", $request_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();

        $po_item_stmt = $conn->prepare("INSERT INTO purchase_order_items (order_id, master_item_id, description, sku, unit, quantity, unit_price, taxable) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        while ($item = $items_result->fetch_assoc()) {
            $po_item_stmt->bind_param(
                "iisssdii",
                $po_id, $item['master_item_id'], $item['description'], $item['sku'], $item['unit'],
                $item['quantity'], $item['price'], $item['taxable']
            );
            $po_item_stmt->execute();
        }
        $items_stmt->close();
        $po_item_stmt->close();

        $update_req_stmt = $conn->prepare("UPDATE materials_requests SET status = 'approved', processed_by = ?, processed_at = NOW(), purchase_order_id = ? WHERE id = ?");
        $update_req_stmt->bind_param("iii", $processed_by, $po_id, $request_id);
        $update_req_stmt->execute();
        $update_req_stmt->close();
        
        $_SESSION['success'] = "Request #{$request_id} approved. Purchase Order #{$po_id} created.";

    } elseif ($action === 'deny') {
        $update_req_stmt = $conn->prepare("UPDATE materials_requests SET status = 'denied', processed_by = ?, processed_at = NOW() WHERE id = ?");
        $update_req_stmt->bind_param("ii", $processed_by, $request_id);
        $update_req_stmt->execute();
        $update_req_stmt->close();
        $_SESSION['success'] = "Request #{$request_id} has been denied.";
    }

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Error processing request: " . $e->getMessage();
}

header("Location: materials_request_admin.php");
exit();