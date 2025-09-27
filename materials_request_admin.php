<?php


require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/is_admin.php';
require_once __DIR__ . '/includes/db.php';

$page_title = 'Materials Request Approval';

// --- Fetch all requesters for the filter dropdown ---
$requesters = [];
$res = $conn->query("SELECT DISTINCT u.id, u.username FROM users u JOIN materials_requests mr ON mr.user_id = u.id ORDER BY u.username");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $requesters[] = $row;
    }
}

// --- Handle Filters ---
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';
$requester_filter = $_GET['requester'] ?? 'all';

// --- Build the database query based on filters ---
$where = [];
$params = [];
$types = "";

if ($status_filter !== 'all') {
    $where[] = "r.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}
if ($date_filter) {
    $where[] = "DATE(r.request_date) = ?";
    $params[] = $date_filter;
    $types .= "s";
}
if ($requester_filter !== 'all') {
    $where[] = "u.username = ?";
    $params[] = $requester_filter;
    $types .= "s";
}

// Base SQL Query
$query = "SELECT r.*, u.username as requester_username, a.username as processed_by_username
          FROM materials_requests r
          JOIN users u ON r.user_id = u.id
          LEFT JOIN users a ON r.processed_by = a.id";

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY r.id DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = $stmt->get_result(); // This variable will be used by the view file

// --- Load the Main Layout ---
$view = 'views/materials_request_admin.php';
include 'templates/layout.php';
?>