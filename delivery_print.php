<?php
//zaiko/delivery_print.php
require_once 'includes/db.php'; // Correct path to db connection
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid Request');
}
$delivery_number = (int)$_GET['id'];

// Fetch the delivery receipt details
$receipt_stmt = $conn->prepare("SELECT * FROM delivery_receipts WHERE delivery_number = ?");
$receipt_stmt->bind_param("i", $delivery_number);
$receipt_stmt->execute();
$receipt = $receipt_stmt->get_result()->fetch_assoc();
$receipt_stmt->close();

if (!$receipt) {
    die('Receipt not found.');
}

// Fetch the delivered items for this receipt
$items_stmt = $conn->prepare(
    "SELECT di.*, mi.name as item_name, mi.sku 
     FROM delivered_items di
     LEFT JOIN master_items mi ON di.item_id = mi.id
     WHERE di.delivery_number = ?"
);
$items_stmt->bind_param("i", $delivery_number);
$items_stmt->execute();
$items = $items_stmt->get_result();
?>

<h1>Delivery Receipt</h1>
<p>Receipt #: <?= htmlspecialchars($receipt['receipt_number']) ?></p>
<p>Client: <?= htmlspecialchars($receipt['client']) ?></p>
<p>Project: <?= htmlspecialchars($receipt['project']) ?></p>
<p>Location: <?= htmlspecialchars($receipt['location']) ?></p>

<h3>Delivered Items:</h3>
<ul>
<?php while ($item = $items->fetch_assoc()): ?>
  <li>
    SKU: <?= htmlspecialchars($item['sku'] ?? 'No SKU') ?> - 
    Name: <?= htmlspecialchars($item['item_name'] ?? 'No Name') ?> — 
    Qty: <?= htmlspecialchars($item['delivered'] ?? 0) ?>
  </li>
<?php endwhile; ?>
</ul>