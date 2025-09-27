<?php
// FILE: zaiko/dashboard.php (The Controller)

// Authentication and Database
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

// --- DATA FETCHING ---

// Get primary inventory statistics
$stats_res = $conn->query("
    SELECT
        COUNT(*) as total_item_types,
        SUM(quantity) as total_stock,
        SUM(CASE WHEN quantity <= min_stock_level THEN 1 ELSE 0 END) as low_stock_item_types
    FROM items
");
$stats = $stats_res->fetch_assoc();
error_log('Dashboard Stats: ' . print_r($stats, true));

// Get total inventory value
$inventory_value_res = $conn->query("
    SELECT
        SUM(unit_price * quantity) as total_nontaxed_value,
        SUM(unit_price * quantity * IF(taxable=1, 1.12, 1)) as total_taxed_value
    FROM items
");
$inventory_value = $inventory_value_res->fetch_assoc();
error_log('Dashboard Inventory Value: ' . print_r($inventory_value, true));

// Get inventory movement for the line chart (last 7 days)
$movement_dates = [];
$items_added_series = [];
$items_removed_series = [];
$movement_res = $conn->query("
    SELECT DATE(created_at) as day,
        SUM(CASE WHEN movement_type='in' THEN quantity ELSE 0 END) as added,
        SUM(CASE WHEN movement_type='out' THEN quantity ELSE 0 END) as removed
    FROM inventory_movements
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 DAY)
    GROUP BY day ORDER BY day ASC
");
while ($row = $movement_res->fetch_assoc()) {
  $movement_dates[] = date('D', strtotime($row['day']));
  $items_added_series[] = (int)$row['added'];
  $items_removed_series[] = (int)$row['removed'];
}
error_log('Dashboard Movement Dates: ' . print_r($movement_dates, true));

// Get Top 5 most stocked items for the bar chart
$top_items_res = $conn->query("SELECT name, quantity FROM items ORDER BY quantity DESC LIMIT 5");
$top_items_labels = [];
$top_items_data = [];
while ($row = $top_items_res->fetch_assoc()) {
    $top_items_labels[] = $row['name'];
    $top_items_data[] = $row['quantity'];
}
error_log('Dashboard Top Items: ' . print_r($top_items_labels, true));

// Get low stock items for the table
$low_stock_items = $conn->query("SELECT name, quantity, min_stock_level FROM items WHERE quantity <= min_stock_level AND min_stock_level > 0 ORDER BY quantity ASC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
error_log('Dashboard Low Stock Items: ' . print_r($low_stock_items, true));

// Get pending deliveries
$pending_deliveries = $conn->query("SELECT COUNT(*) as count FROM delivery_receipts WHERE outstanding > 0")->fetch_assoc()['count'];
error_log('Dashboard Pending Deliveries: ' . $pending_deliveries);

// Get recent activity
$recent_activity = $conn->query("
    SELECT m.*, i.name as item_name, u.username as user
    FROM inventory_movements m
    JOIN items i ON m.item_id = i.id
    JOIN users u ON m.user_id = u.id
    ORDER BY m.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// ---- PAGE SETUP ----
$page_title = 'Dashboard';
$view = 'views/dashboard.php'; // Defines the path to the view file

// Load the main template, which will in turn load the view
include 'templates/layout.php';
?>