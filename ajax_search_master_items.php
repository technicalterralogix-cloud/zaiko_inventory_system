<?php
require_once 'includes/db.php';
require_once 'includes/auth.php'; // Ensures only logged-in users can access

header('Content-Type: application/json');

$searchTerm = $_GET['q'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

if (strlen($searchTerm) < 2) {
    echo json_encode(['items' => [], 'total_count' => 0]);
    exit;
}

// Search query
$stmt = $conn->prepare("SELECT id, name, sku, description, unit, unit_price, supplier FROM master_items WHERE (name LIKE ? OR sku LIKE ?) LIMIT ? OFFSET ?");
$likeTerm = "%{$searchTerm}%";
$stmt->bind_param("ssii", $likeTerm, $likeTerm, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Count total results for pagination
$stmt_count = $conn->prepare("SELECT COUNT(id) as total FROM master_items WHERE (name LIKE ? OR sku LIKE ?)");
$stmt_count->bind_param("ss", $likeTerm, $likeTerm);
$stmt_count->execute();
$total_count = $stmt_count->get_result()->fetch_assoc()['total'];
$stmt_count->close();

echo json_encode([
    'items' => $items,
    'total_count' => $total_count
]);
?>