<?php
// zaiko/delete_master_item.php
error_reporting(E_ALL); // Ensure all errors are reported
ini_set('display_errors', 1); // Ensure errors are displayed

error_log("delete_master_item.php: Script started.");

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

error_log("delete_master_item.php: Config and Auth included.");

header('Content-Type: application/json');

// Check if $conn is a valid object
if (!isset($conn) || $conn->connect_error) {
    error_log("delete_master_item.php: Database connection failed or not set. Error: " . ($conn->connect_error ?? 'N/A'));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection error.']);
    exit;
}
error_log("delete_master_item.php: Database connection successful.");

// Check if the user is an admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    error_log("delete_master_item.php: Unauthorized access attempt.");
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}
error_log("delete_master_item.php: User is admin.");

// Check if the request is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("delete_master_item.php: Invalid request method.");
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}
error_log("delete_master_item.php: Request method is POST.");

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    error_log("delete_master_item.php: CSRF token validation failed. Session: " . ($_SESSION['csrf_token'] ?? 'N/A') . ", Post: " . ($_POST['csrf_token'] ?? 'N/A'));
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit;
}
error_log("delete_master_item.php: CSRF token valid.");

// Validate item ID
$itemId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$itemId) {
    error_log("delete_master_item.php: Invalid item ID. Received: " . ($_POST['id'] ?? 'N/A'));
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Invalid item ID.']);
    exit;
}
error_log("delete_master_item.php: Item ID valid: " . $itemId);

// Start a transaction
$conn->begin_transaction();
error_log("delete_master_item.php: Transaction started.");

try {
    // 1. Get all item_ids from the 'items' table linked to this master_item_id
    $sql_select_item_ids = "SELECT id FROM items WHERE master_item_id = ?";
    error_log("delete_master_item.php: Preparing select item_ids statement.");
    $stmt_select_item_ids = $conn->prepare($sql_select_item_ids);
    if ($stmt_select_item_ids === false) {
        error_log("delete_master_item.php: Error preparing select item_ids statement: " . $conn->error);
        throw new Exception('Error preparing select item_ids statement: ' . $conn->error);
    }
    $stmt_select_item_ids->bind_param('i', $itemId); // $itemId is the master_item_id
    error_log("delete_master_item.php: Executing select item_ids statement for master_item_id: " . $itemId);
    $stmt_select_item_ids->execute();
    $result_item_ids = $stmt_select_item_ids->get_result();
    $item_ids_to_delete = [];
    while ($row = $result_item_ids->fetch_assoc()) {
        $item_ids_to_delete[] = $row['id'];
    }
    $stmt_select_item_ids->close();
    error_log("delete_master_item.php: Found item_ids to delete: " . implode(',', $item_ids_to_delete));

    // If there are associated items, delete their movements and returned items
    if (!empty($item_ids_to_delete)) {
        $placeholders = implode(',', array_fill(0, count($item_ids_to_delete), '?'));

        // Delete dependent records from inventory_movements
        $sql_delete_movements = "DELETE FROM inventory_movements WHERE item_id IN ($placeholders)";
        error_log("delete_master_item.php: Preparing delete movements statement: " . $sql_delete_movements);
        $stmt_movements = $conn->prepare($sql_delete_movements);
        if ($stmt_movements === false) {
            error_log("delete_master_item.php: Error preparing movements delete statement: " . $conn->error);
            throw new Exception('Error preparing movements delete statement: ' . $conn->error);
        }
        $types = str_repeat('i', count($item_ids_to_delete));
        error_log("delete_master_item.php: Binding movements parameters: " . $types . " for " . implode(',', $item_ids_to_delete));
        $stmt_movements->bind_param($types, ...$item_ids_to_delete);
        error_log("delete_master_item.php: Executing delete movements statement.");
        if (!$stmt_movements->execute()) {
            error_log("delete_master_item.php: Failed to delete inventory movements: " . $stmt_movements->error);
            throw new Exception('Failed to delete inventory movements: ' . $stmt_movements->error);
        }
        $stmt_movements->close();
        error_log("delete_master_item.php: Inventory movements deleted.");

        // Delete dependent records from returned_items
        $sql_delete_returned_items = "DELETE FROM returned_items WHERE item_id IN ($placeholders)";
        error_log("delete_master_item.php: Preparing delete returned items statement: " . $sql_delete_returned_items);
        $stmt_returned_items = $conn->prepare($sql_delete_returned_items);
        if ($stmt_returned_items === false) {
            error_log("delete_master_item.php: Error preparing returned items delete statement: " . $conn->error);
            throw new Exception('Error preparing returned items delete statement: ' . $conn->error);
        }
        error_log("delete_master_item.php: Binding returned items parameters: " . $types . " for " . implode(',', $item_ids_to_delete));
        $stmt_returned_items->bind_param($types, ...$item_ids_to_delete);
        error_log("delete_master_item.php: Executing delete returned items statement.");
        if (!$stmt_returned_items->execute()) {
            error_log("delete_master_item.php: Failed to delete returned items: " . $stmt_returned_items->error);
            throw new Exception('Failed to delete returned items: ' . $stmt_returned_items->error);
        }
        $stmt_returned_items->close();
        error_log("delete_master_item.php: Returned items deleted.");

        // Now, delete the items themselves
        $sql_delete_items = "DELETE FROM items WHERE id IN ($placeholders)";
        error_log("delete_master_item.php: Preparing delete items statement: " . $sql_delete_items);
        $stmt_items = $conn->prepare($sql_delete_items);
        if ($stmt_items === false) {
            error_log("delete_master_item.php: Error preparing items delete statement: " . $conn->error);
            throw new Exception('Error preparing items delete statement: ' . $conn->error);
        }
        error_log("delete_master_item.php: Binding items parameters: " . $types . " for " . implode(',', $item_ids_to_delete));
        $stmt_items->bind_param($types, ...$item_ids_to_delete);
        error_log("delete_master_item.php: Executing delete items statement.");
        if (!$stmt_items->execute()) {
            error_log("delete_master_item.php: Failed to delete items: " . $stmt_items->error);
            throw new Exception('Failed to delete items: ' . $stmt_items->error);
        }
        $stmt_items->close();
        error_log("delete_master_item.php: Items deleted.");
    }

    // 2. Delete the item from master_items
    $sql_delete_master_item = "DELETE FROM master_items WHERE id = ?";
    error_log("delete_master_item.php: Preparing delete master item statement.");
    $stmt_master_item = $conn->prepare($sql_delete_master_item);
    if ($stmt_master_item === false) {
        error_log("delete_master_item.php: Error preparing master item delete statement: " . $conn->error);
        throw new Exception('Error preparing master item delete statement: ' . $conn->error);
    }
    $stmt_master_item->bind_param('i', $itemId);
    error_log("delete_master_item.php: Executing delete master item statement for id: " . $itemId);
    if (!$stmt_master_item->execute()) {
        error_log("delete_master_item.php: Failed to delete master item: " . $stmt_master_item->error);
        throw new Exception('Failed to delete master item: ' . $stmt_master_item->error);
    }
        error_log("delete_master_item.php: Master item deletion attempted. Affected rows: " . $stmt_master_item->affected_rows);


    if ($stmt_master_item->affected_rows > 0) {
        $conn->commit(); // Commit transaction if both deletions are successful
        error_log("delete_master_item.php: Transaction committed. Success.");
        http_response_code(200); // OK
        echo json_encode(['success' => true, 'message' => 'Item and all associated records deleted successfully!']);
    } else {
        $conn->rollback(); // Rollback if master item not found
        error_log("delete_master_item.php: Transaction rolled back. Master item not found or already deleted.");
        http_response_code(404); // Not Found
        echo json_encode(['success' => false, 'message' => 'Master item not found or already deleted.']);
    }
    $stmt_master_item->close();
} catch (Exception $e) {
    $conn->rollback(); // Rollback on any error
    error_log("delete_master_item.php: Caught exception: " . $e->getMessage() . " on line " . $e->getLine() . " in " . $e->getFile());
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Deletion failed: ' . $e->getMessage()]);
}

// Only attempt to close the connection if it's a valid mysqli object
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
error_log("delete_master_item.php: Script finished.");
exit;
?>