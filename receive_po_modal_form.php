<?php
//zaiko/receive_po_modal_form.php
if (isset($_GET['session_id'])) { session_id($_GET['session_id']); }
session_start();
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$po_id = isset($_GET['po_id']) ? intval($_GET['po_id']) : 0;
if ($po_id <= 0) { die('<div class="alert alert-danger">Invalid PO ID.</div>'); }

$stmt = $conn->prepare("SELECT po.*, s.name AS supplier_name FROM purchase_orders po LEFT JOIN suppliers s ON s.id = po.supplier_id WHERE po.id = ?");
$stmt->bind_param("i", $po_id);
$stmt->execute();
$po_header = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$po_header) { die('<div class="alert alert-danger">Purchase Order not found.</div>'); }

$stmt = $conn->prepare("SELECT poi.*, mi.name AS item_name, mi.unit, mi.sku FROM purchase_order_items poi LEFT JOIN master_items mi ON mi.id = poi.master_item_id WHERE poi.order_id = ?");
$stmt->bind_param("i", $po_id);
$stmt->execute();
$po_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<form id="receive-po-form" action="process_po_receipt.php?session_id=<?= session_id() ?>" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="po_id" value="<?= htmlspecialchars($po_header['id']) ?>">
    
    <div class="row mb-3">
        <div class="col-md-4"><label class="form-label">Supplier</label><input type="text" class="form-control" value="<?= htmlspecialchars($po_header['supplier_name']) ?>" readonly></div>
        <div class="col-md-4"><label class="form-label">Order Date</label><input type="text" class="form-control" value="<?= date('Y-m-d', strtotime($po_header['order_date'])) ?>" readonly></div>
        <div class="col-md-4"><label class="form-label">Status</label><input type="text" class="form-control" value="<?= ucfirst(str_replace('_', ' ', $po_header['status'])) ?>" readonly></div>
    </div>
    <div class="row mb-3">
        <div class="col-md-6"><label for="sales_invoice_no" class="form-label">Sales Invoice #</label><input type="text" name="sales_invoice_no" id="sales_invoice_no" class="form-control" value="<?= htmlspecialchars($po_header['sales_invoice_no'] ?? '') ?>"></div>
        <div class="col-md-6"><label for="received_date" class="form-label">Date Received</label><input type="date" class="form-control" name="received_date" value="<?= date('Y-m-d') ?>" required></div>
    </div>

    <div class="table-responsive mb-3">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr><th>Item</th><th class="text-end">Ordered</th><th class="text-end">Received</th><th class="text-end">Outstanding</th><th style="width: 20%;">Qty Receiving Now</th></tr>
            </thead>
            <tbody>
            <?php
            $has_outstanding_items = false;
            foreach ($po_items as $item):
                $ordered = (float)($item['quantity'] ?? 0);
                $received = (float)($item['quantity_received'] ?? 0);
                $outstanding = $ordered - $received;
                if ($outstanding > 0) {
                    $has_outstanding_items = true;
                }
            ?>
                <tr>
                    <td><?= htmlspecialchars($item['item_name']) ?><small class="d-block text-muted">SKU: <?= htmlspecialchars($item['sku'] ?? 'N/A') ?></small></td>
                    <td class="text-end"><?= number_format($ordered, 2) ?></td>
                    <td class="text-end"><?= number_format($received, 2) ?></td>
                    <td class="text-end fw-bold"><?= number_format($outstanding, 2) ?></td>
                    <td>
                        <?php if ($outstanding > 0): ?>
                        <input type="number" class="form-control form-control-sm text-end" name="items[<?= $item['id'] ?>][qty_receiving_now]" value="0" min="0" max="<?= $outstanding ?>" step="any" required>
                        <input type="hidden" name="items[<?= $item['id'] ?>][master_item_id]" value="<?= $item['master_item_id'] ?>">
                        <?php else: ?>
                        <input type="text" class="form-control form-control-sm text-end bg-light" value="-" readonly>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="mb-3"><label class="form-label">Receiving Notes (Optional)</label><textarea class="form-control" name="receiving_notes" rows="2"></textarea></div>
    <div class="d-flex justify-content-end">
        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>
        <?php if ($has_outstanding_items): ?>
        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Process Receipt & Update Stock</button>
        <?php else: ?>
        <button type="button" class="btn btn-success" disabled>All Items Received</button>
        <?php endif; ?>
    </div>
</form>
<div id="receive-po-result" class="mt-3"></div>