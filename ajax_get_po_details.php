<?php
if (isset($_GET['session_id'])) { session_id($_GET['session_id']); }
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isset($_GET['po_id'])) { die("Invalid request"); }
$po_id = intval($_GET['po_id']);

// Fetch PO Header
$stmt_po = $conn->prepare("SELECT po.*, s.name as supplier_name, u.username as creator_username, mr.id as material_request_id_display FROM purchase_orders po LEFT JOIN suppliers s ON po.supplier_id = s.id LEFT JOIN users u ON po.created_by = u.id LEFT JOIN materials_requests mr ON po.request_id = mr.id WHERE po.id = ?");
$stmt_po->bind_param("i", $po_id);
$stmt_po->execute();
$po_header = $stmt_po->get_result()->fetch_assoc();
$stmt_po->close();

if (!$po_header) { die("<div class='alert alert-danger'>Purchase Order not found.</div>"); }

// Fetch PO Items
$stmt_items = $conn->prepare("SELECT poi.*, mi.name as item_name, mi.sku, mi.unit FROM purchase_order_items poi LEFT JOIN master_items mi ON poi.master_item_id = mi.id WHERE poi.order_id = ? ORDER BY poi.id ASC");
$stmt_items->bind_param("i", $po_id);
$stmt_items->execute();
$po_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_items->close();

function get_po_status_badge_class($status) {
    switch (strtolower($status)) {
        case 'pending': return 'warning text-dark';
        case 'fully_received': return 'success';
        case 'cancelled': return 'danger';
        default: return 'secondary';
    }
}
?>
<div class="container-fluid">
    <h4 class="mb-3">PO-<?= str_pad($po_header['id'], 5, '0', STR_PAD_LEFT) ?> Details</h4>
    <div class="row mb-3">
        <div class="col-md-6">
            <p class="mb-1"><strong>Supplier:</strong> <?= htmlspecialchars($po_header['supplier_name']) ?></p>
            <p class="mb-1"><strong>Order Date:</strong> <?= date('M d, Y', strtotime($po_header['order_date'])) ?></p>
            <p class="mb-1"><strong>Status:</strong> <span class="badge bg-<?= get_po_status_badge_class($po_header['status']) ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $po_header['status']))) ?></span></p>
        </div>
        <div class="col-md-6">
             <p class="mb-1"><strong>Invoice #:</strong> <?= htmlspecialchars($po_header['sales_invoice_no'] ?? '-') ?></p>
            <?php if (!empty($po_header['material_request_id_display'])): ?>
                <p class="mb-1"><strong>Material Request:</strong> MR-<?= htmlspecialchars($po_header['material_request_id_display']) ?></p>
            <?php endif; ?>
            <p class="mb-1"><strong>Created By:</strong> <?= htmlspecialchars($po_header['creator_username']) ?></p>
        </div>
    </div>
    <h5 class="mb-2">Items on this Purchase Order:</h5>
    <div class="table-responsive">
        <table class="table table-sm table-striped table-bordered">
            <thead class="table-light">
                <tr><th>Item</th><th>SKU</th><th class="text-end">Qty Ordered</th><th class="text-end">Unit Price</th><th class="text-end">Subtotal</th><th class="text-end">Qty Received</th></tr>
            </thead>
            <tbody>
            <?php $grand_total = 0; if (!empty($po_items)): foreach ($po_items as $item):
                $subtotal = (float)$item['quantity'] * (float)$item['unit_price'];
                $total_with_tax = $subtotal * (1 + ($item['taxable'] ? 0.12 : 0));
                $grand_total += $total_with_tax;
            ?>
                <tr>
                    <td><?= htmlspecialchars($item['item_name']) ?></td>
                    <td><?= htmlspecialchars($item['sku'] ?? 'N/A') ?></td>
                    <td class="text-end"><?= number_format($item['quantity'], 2) ?></td>
                    <td class="text-end">₱<?= number_format($item['unit_price'], 2) ?></td>
                    <td class="text-end">₱<?= number_format($subtotal, 2) ?></td>
                    <td class="text-end"><?= number_format($item['quantity_received'], 2) ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6" class="text-center">No items found for this purchase order.</td></tr>
            <?php endif; ?>
            </tbody>
            <?php if (!empty($po_items)): ?>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-end">Estimated Grand Total (with Tax):</th>
                    <th class="text-end" colspan="2">₱<?= number_format($grand_total, 2) ?></th>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>