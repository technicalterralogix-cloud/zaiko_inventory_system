<?php
// zaiko/master_items.php 
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

// Generate CSRF token if not already set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = "Master Items";
$view = __DIR__ . '/views/master_items_view.php';

$sql = "SELECT 
            m.id, 
            m.sku, 
            m.name, 
            m.description, 
            m.supplier, 
            m.serial_number, 
            m.unit, 
            m.status, 
            m.quantity, 
            m.unit_price, 
            (m.quantity * m.unit_price) AS total, 
            m.min_stock_level, 
            m.category_id, 
            c.name AS category_name,
            m.price_taxed,
            m.price_nontaxed,
            m.price,
            m.created_at
        FROM master_items m
        LEFT JOIN categories c ON m.category_id = c.id
        ORDER BY m.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$form_data = ['items' => $items];

include __DIR__ . '/templates/layout.php';
