<?php
//zaiko/delivery_create_submit.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$receipt_number = $_POST['receipt_number'];
$delivery_number = $_POST['delivery_number'];
$material_request_id = $_POST['material_request_id'];
$client = $_POST['client'];
$project = $_POST['project'];
$location = $_POST['location'];

$stmt = $conn->prepare("INSERT INTO delivery_receipts (receipt_number, client, project, location, delivery_number) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("ssssi", $receipt_number, $client, $project, $location, $delivery_number);
$stmt->execute();
$receipt_id = $stmt->insert_id;

// Corrected logic to save the right item ID
$request_id = (int)$material_request_id;
$result = $conn->query("SELECT master_item_id, quantity, description FROM materials_request_items WHERE request_id = $request_id");

while ($row = $result->fetch_assoc()) {
    $master_item_id = $row['master_item_id'];
    $qty = $row['quantity'];
    $description = $row['description'];

    // Find a corresponding item in the 'items' table (current inventory)
    $item_result = $conn->query("SELECT id FROM items WHERE master_item_id = $master_item_id LIMIT 1");
    $item_id_for_delivery = null;
    if ($item_row = $item_result->fetch_assoc()) {
        $item_id_for_delivery = $item_row['id'];
    }

    // Now insert the correct item ID into delivered_items
    // Also saving the original description from the request for historical accuracy
    $insert_stmt = $conn->prepare("INSERT INTO delivered_items (receipt_id, item_id, quantity_delivered, ordered, item_description) VALUES (?, ?, ?, ?, ?)");
    $insert_stmt->bind_param("iiids", $receipt_id, $item_id_for_delivery, $qty, $qty, $description);
    $insert_stmt->execute();
}

echo "Delivery Receipt Created Successfully.";
header("Location: delivery_history.php"); // Redirect to history page
exit();
?>

