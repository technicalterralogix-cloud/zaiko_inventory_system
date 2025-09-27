<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/is_admin.php';
require_once __DIR__ . '/includes/db.php';

$request_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$request_id) {
    $_SESSION['error'] = "Invalid request ID.";
    header("Location: materials_request_admin.php");
    exit();
}

$page_title = "Edit Materials Request #{$request_id}";

// Fetch the main request details
$stmt = $conn->prepare("SELECT r.*, u.username as requester_username FROM materials_requests r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request || $request['status'] !== 'pending') {
    $_SESSION['error'] = "This request cannot be edited because it is no longer pending.";
    header("Location: materials_request_admin.php");
    exit();
}

// Fetch the items for the request
$items_stmt = $conn->prepare("
    SELECT mri.*, mi.name as item_name, mi.description as item_description 
    FROM materials_request_items mri
    LEFT JOIN master_items mi ON mri.master_item_id = mi.id
    WHERE mri.request_id = ?
");
$items_stmt->bind_param("i", $request_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$items = [];
while ($row = $items_result->fetch_assoc()) {
    $items[] = $row;
}
$items_stmt->close();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Load the view within the main layout
$view = 'views/materials_request_edit.php';
include 'templates/layout.php';
?>