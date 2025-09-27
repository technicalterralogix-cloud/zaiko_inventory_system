<?php
require_once __DIR__ . '/includes/db.php';
header('Content-Type: application/json');

$name = trim($_POST['name'] ?? '');

if ($name === '') {
    echo json_encode(['success' => false, 'message' => 'Category name is required.']);
    exit;
}

// Check if category already exists
$check_stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
$check_stmt->bind_param("s", $name);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Category already exists.']);
    $check_stmt->close();
    $conn->close();
    exit;
}
$check_stmt->close();


$stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
$stmt->bind_param("s", $name);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Category added successfully!', 'id' => $stmt->insert_id, 'name' => $name]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add category.']);
}
$stmt->close();
$conn->close();