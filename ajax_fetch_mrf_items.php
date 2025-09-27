<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
$id = intval($_GET['id']);

// Correctly join with master_items to get the canonical name
$result = $conn->query("SELECT mri.quantity, mi.name FROM materials_request_items mri 
                        JOIN master_items mi ON mri.master_item_id = mi.id 
                        WHERE mri.request_id = $id");

while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['name']}</td><td>{$row['quantity']}</td></tr>";
}
?>

