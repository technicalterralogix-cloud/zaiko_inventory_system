<?php
error_log("materials_request_save.php: Script started.");

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

error_log("materials_request_save.php: SESSION data: " . print_r($_SESSION, true));
error_log("materials_request_save.php: POST data: " . print_r($_POST, true));

// --- Security & Validation ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']) || empty($_POST['items'])) {
    $_SESSION['error'] = "Invalid request or no items added.";
    header("Location: materials_request.php");
    exit();
}

if (empty($_POST['supplier_id'])) {
    $_SESSION['error'] = "Supplier is required. Please select a supplier.";
    header("Location: materials_request.php");
    exit();
}

// --- Data Preparation ---
$user_id = $_SESSION['user_id'];
$supplier_id = (int)$_POST['supplier_id'];
$request_date = date('Y-m-d H:i:s', strtotime($_POST['request_date'] ?? 'now'));
$tax_rate_percentage = isset($_POST['tax_rate']) ? (float)$_POST['tax_rate'] : 12;

// --- Database Transaction ---
$conn->begin_transaction();
try {
    // 1. Insert the main request record with temporary zero totals
    $stmt = $conn->prepare("INSERT INTO materials_requests (user_id, supplier_id, request_date, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("iis", $user_id, $supplier_id, $request_date);
    $stmt->execute();
    $request_id = $conn->insert_id;
    $stmt->close();

    if (!$request_id) {
        throw new Exception("Failed to create the main request record.");
    }

    $sum_nontaxed = 0;
    $sum_tax = 0;

    // 2. Prepare a single statement to insert all items
    $item_sql = "INSERT INTO materials_request_items (request_id, master_item_id, name, description, sku, unit, quantity, price, unit_price, taxable, subtotal, tax_amount, total, category) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_item = $conn->prepare($item_sql);

    // 3. Loop through submitted items, calculate values, and execute the insert
    foreach ($_POST['items'] as $item) {
        if (empty($item['master_item_id']) || !isset($item['qty']) || !isset($item['price'])) {
            continue; // Skip any incomplete item data
        }

        $quantity = (float)$item['qty'];
        $price = (float)$item['price'];
        $is_taxable = isset($item['taxable']) ? 1 : 0;
        
        $subtotal = $quantity * $price;
        $tax_amount = $is_taxable ? $subtotal * ($tax_rate_percentage / 100) : 0;
        $total = $subtotal + $tax_amount;
        
        $stmt_item->bind_param(
            "iissssdddiddss", // Type string is now longer
            $request_id, $item['master_item_id'], $item['name'], $item['description'], $item['sku'], $item['unit'],
            $quantity, 
            $price, // Save to the 'price' column
            $price, // ALSO save to the 'unit_price' column
            $is_taxable, $subtotal, $tax_amount, $total, $item['category']
        );
        $stmt_item->execute();
        
        $sum_nontaxed += $subtotal;
        $sum_tax += $tax_amount;
    }
    $stmt_item->close();

    // 4. Update the main request record with the final calculated totals
    $sum_grand_total = $sum_nontaxed + $sum_tax;
    $stmt_update = $conn->prepare("UPDATE materials_requests SET total_amount_nontaxed = ?, total_tax_amount = ?, grand_total_amount = ? WHERE id = ?");
    $stmt_update->bind_param("dddi", $sum_nontaxed, $sum_tax, $sum_grand_total, $request_id);
    $stmt_update->execute();
    $stmt_update->close();

    // 5. Commit the transaction if all steps succeeded
    $conn->commit();
    $_SESSION['success'] = "Material Request #{$request_id} submitted successfully!";
    header("Location: materials_request_admin.php");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    error_log("Material Request Save Error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while saving the request: " . $e->getMessage();
    header("Location: materials_request.php");
    exit();
}
?>