<?php
// --- SESSION ID WORKAROUND ---
if (isset($_GET['session_id'])) {
    session_id($_GET['session_id']);
}

session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/is_admin.php'; // Ensure only admins can delete

// Check for a valid CSRF token
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid security token. Please try again.";
    header("Location: materials_request_admin.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $request_id = intval($_POST['id']);

    try {
        $conn->begin_transaction();

                /* Temporarily Disabled for Testing
        $po_check_stmt = $conn->prepare("SELECT id FROM purchase_orders WHERE request_id = ?");
        $po_check_stmt->bind_param("i", $request_id);
        $po_check_stmt->execute();
        $po_result = $po_check_stmt->get_result();

        if ($po_result->num_rows > 0) {
            $_SESSION['error'] = "Cannot delete Request #{$request_id} because it is already linked to a Purchase Order.";
            header("Location: materials_request_admin.php");
            exit();
        }
        $po_check_stmt->close();
        */

        $stmt_items = $conn->prepare("DELETE FROM materials_request_items WHERE request_id = ?");
        $stmt_items->bind_param("i", $request_id);
        $stmt_items->execute();
        $stmt_items->close();

        $stmt_req = $conn->prepare("DELETE FROM materials_requests WHERE id = ?");
        $stmt_req->bind_param("i", $request_id);
        $stmt_req->execute();
        
        if ($stmt_req->affected_rows > 0) {
            $conn->commit();
            $_SESSION['success'] = "Request #{$request_id} has been permanently deleted.";
        } else {
            $conn->rollback();
            $_SESSION['error'] = "Could not find Request #{$request_id} to delete.";
        }
        $stmt_req->close();

    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "A database error occurred: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid request method.";
}

header("Location: materials_request_admin.php");
exit();
?>