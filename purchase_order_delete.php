<?php
// --- SESSION ID WORKAROUND ---
if (isset($_GET['session_id'])) {
    session_id($_GET['session_id']);
}

session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/is_admin.php'; // Or appropriate role check

// Check for a valid CSRF token
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid security token. Please try again.";
    header("Location: purchase_orders.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['po_id'])) {
    $po_id = intval($_POST['po_id']);

    try {
        $conn->begin_transaction();

                /* Temporarily Disabled for Testing
        // Optional: Add check here to prevent deleting received/cancelled orders
        $status_check_stmt = $conn->prepare("SELECT status FROM purchase_orders WHERE id = ?");
        $status_check_stmt->bind_param("i", $po_id);
        $status_check_stmt->execute();
        $status_result = $status_check_stmt->get_result()->fetch_assoc();
        $status_check_stmt->close();

        if ($status_result && ($status_result['status'] === 'fully_received' || $status_result['status'] === 'partially_received')) {
             $_SESSION['error'] = "Cannot delete PO #{$po_id} because it has already been received.";
             header("Location: purchase_orders.php");
             exit();
        }
        */


        // Unlink the Material Request from this Purchase Order
        $stmt_unlink_mr = $conn->prepare("UPDATE materials_requests SET purchase_order_id = NULL WHERE purchase_order_id = ?");
        $stmt_unlink_mr->bind_param("i", $po_id);
        $stmt_unlink_mr->execute();
        $stmt_unlink_mr->close();

        // Delete items from the purchase order
        $stmt_items = $conn->prepare("DELETE FROM purchase_order_items WHERE order_id = ?");
        $stmt_items->bind_param("i", $po_id);
        $stmt_items->execute();
        $stmt_items->close();

        // Delete the main purchase order
        $stmt_po = $conn->prepare("DELETE FROM purchase_orders WHERE id = ?");
        $stmt_po->bind_param("i", $po_id);
        $stmt_po->execute();
        
        if ($stmt_po->affected_rows > 0) {
            $conn->commit();
            $_SESSION['success'] = "Purchase Order #{$po_id} has been permanently deleted.";
        } else {
            $conn->rollback();
            $_SESSION['error'] = "Could not find Purchase Order #{$po_id} to delete.";
        }
        $stmt_po->close();

    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "A database error occurred: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid request method or PO ID not provided.";
}

header("Location: purchase_orders.php");
exit();
?>