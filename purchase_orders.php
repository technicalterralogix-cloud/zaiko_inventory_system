<?php

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
$page_title = "Purchase Orders";
$status_filter = $_GET['status'] ?? 'all';
$search_term = trim($_GET['search'] ?? '');
$query = "SELECT po.*, s.name as supplier_name, u.username as created_by_username, po.request_id as material_request_id_display, IFNULL(SUM(poi.quantity * poi.unit_price * (1 + IF(poi.taxable=1, 0.12, 0))), 0) as total_est FROM purchase_orders po LEFT JOIN suppliers s ON po.supplier_id = s.id LEFT JOIN users u ON po.created_by = u.id LEFT JOIN purchase_order_items poi ON poi.order_id = po.id WHERE 1=1";
$params = [];
$types = '';
if ($status_filter !== 'all') {
    $query .= " AND po.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}
if ($search_term !== '') {
    $query .= " AND (po.sales_invoice_no LIKE ? OR po.notes LIKE ? OR s.name LIKE ?)";
    $like_term = '%' . $search_term . '%';
    $params = array_merge($params, [$like_term, $like_term, $like_term]);
    $types .= 'sss';
}
$query .= " GROUP BY po.id ORDER BY po.id DESC";
$stmt = $conn->prepare($query);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders = $stmt->get_result();
$view = 'views/purchase_orders.php';
include 'templates/layout.php';
?>