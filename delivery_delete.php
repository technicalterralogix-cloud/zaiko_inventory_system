<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (!isset($_POST['delivery_number']) || !is_numeric($_POST['delivery_number'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: delivery_history.php");
    exit();
}

$delivery_number = (int)$_POST['delivery_number'];

// Check for admin privileges
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "You are not authorized to perform this action.";
    header("Location: delivery_history.php");
    exit();
}

$conn->begin_transaction();

try {
    // Delete from delivered_items first
    $stmt_items = $conn->prepare("DELETE FROM delivered_items WHERE delivery_number = ?");
    $stmt_items->bind_param("i", $delivery_number);
    $stmt_items->execute();
    $stmt_items->close();

    // Delete from delivery_receipts
    $stmt_receipt = $conn->prepare("DELETE FROM delivery_receipts WHERE delivery_number = ?");
    $stmt_receipt->bind_param("i", $delivery_number);
    $stmt_receipt->execute();
    
    if ($stmt_receipt->affected_rows > 0) {
        $conn->commit();
        $_SESSION['success'] = "Delivery receipt #{$delivery_number} has been deleted.";
    } else {
        $conn->rollback();
        $_SESSION['error'] = "Could not find delivery receipt #{$delivery_number} to delete.";
    }
    $stmt_receipt->close();

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "A database error occurred: " . $e->getMessage();
}

header("Location: delivery_history.php");
exit();
?>