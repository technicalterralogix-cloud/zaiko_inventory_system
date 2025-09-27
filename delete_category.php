<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php'; // optional, if you want role restriction

header('Content-Type: application/json');

// Ensure only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method.']);
    exit;
}

$category_id = $_POST['id'] ?? null;

if (!$category_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Category ID is required.']);
    exit;
}

// Check if any items are using this category
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM master_items WHERE category_id = ?");
$stmt->bind_param('i', $category_id);
$stmt->execute();
$count = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

if ($count > 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Cannot delete category because it is assigned to items.']);
    exit;
}

// Delete the category
$stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
$stmt->bind_param('i', $category_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Category deleted successfully.']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to delete category.']);
}

$stmt->close();
$conn->close();
