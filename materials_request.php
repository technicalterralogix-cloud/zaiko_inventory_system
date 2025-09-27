<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

// Fetch suppliers for the dropdown
$suppliers_list = [];
$suppliers_result = $conn->query("SELECT id, name FROM suppliers ORDER BY name ASC");
if ($suppliers_result) {
    while ($supplier = $suppliers_result->fetch_assoc()) {
        $suppliers_list[] = $supplier;
    }
}

// Ensure CSRF token is set for the form submission
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = "Create Materials Request";
$view = 'views/materials_request_form.php';
include 'templates/layout.php';
?>