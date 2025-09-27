<?php
// /zaiko/ajax_get_request_edit.php
session_start();
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/is_admin.php'; // edit allowed for admin/manager only
require_once __DIR__ . '/includes/db.php';

if (!isset($_GET['id']) || !ctype_digit((string)$_GET['id'])) {
    http_response_code(400);
    echo '<div class="alert alert-danger">Missing or invalid request ID.</div>';
    exit;
}
$request_id = (int)$_GET['id'];

// Load items for the request
$sql = "SELECT id, name, description, sku, unit, quantity, 
               COALESCE(unit_price, price) AS unit_price, taxable, 
               subtotal, tax_amount, total
        FROM materials_request_items
        WHERE request_id = ?
        ORDER BY id ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo '<div class="alert alert-warning">No items found for this request.</div>';
    exit;
}
?>
<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Item</th>
                <th>Description</th>
                <th>SKU</th>
                <th>Unit</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Quantity</th>
                <th>Taxable</th>
                <th class="text-end">Subtotal</th>
                <th class="text-end">Tax</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
        <?php 
        $i = 1;
        while ($row = $res->fetch_assoc()): 
            $item_id = (int)$row['id'];
            $unit_price = (float)$row['unit_price'];
            $qty = (float)$row['quantity'];
            $taxable = (int)$row['taxable'] ? 1 : 0;
        ?>
            <tr>
                <td><?= $i++; ?></td>
                <td><?= htmlspecialchars($row['name'] ?? '') ?></td>
                <td><input type="text" class="form-control form-control-sm" 
                           name="items[<?= $item_id ?>][description]" 
                           value="<?= htmlspecialchars($row['description'] ?? '') ?>"></td>
                <td><?= htmlspecialchars($row['sku'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['unit'] ?? '') ?></td>
                <td class="text-end" style="max-width:130px;">
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end"
                           name="items[<?= $item_id ?>][unit_price]"
                           value="<?= number_format($unit_price, 2, '.', '') ?>">
                </td>
                <td class="text-end" style="max-width:130px;">
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end"
                           name="items[<?= $item_id ?>][quantity]"
                           value="<?= number_format($qty, 2, '.', '') ?>">
                </td>
                <td class="text-center">
                    <input type="checkbox" class="form-check-input"
                           name="items[<?= $item_id ?>][taxable]"
                           value="1" <?= $taxable ? 'checked' : '' ?>>
                </td>
                <td class="text-end">₱<?= number_format((float)$row['subtotal'], 2) ?></td>
                <td class="text-end">₱<?= number_format((float)$row['tax_amount'], 2) ?></td>
                <td class="text-end">₱<?= number_format((float)$row['total'], 2) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<p class="text-muted small mb-0">Note: Changing <em>Unit Price</em>, <em>Quantity</em>, or <em>Taxable</em> will be saved and totals will be recalculated.</p>
