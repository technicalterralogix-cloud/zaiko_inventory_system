<?php
global $orders, $status_filter, $search_term;

$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
function displayOrDash($value) { return ($value !== null && $value !== '') ? htmlspecialchars($value) : '<span class="text-muted">-</span>'; }
?>
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

<div class="container-fluid mt-4">
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex align-items-center" style="height: 60px;">
            <h3 class="card-title mb-0">Purchase Orders</h3>
        </div>
        <div class="card-body">
            <form class="row mb-4 align-items-end" method="GET" action="purchase_orders.php">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="all">All Statuses</option>
                        <option value="pending" <?= ($status_filter ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="fully_received" <?= ($status_filter ?? '') == 'fully_received' ? 'selected' : '' ?>>Fully Received</option>
                        <option value="cancelled" <?= ($status_filter ?? '') == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" placeholder="Search invoice, note, supplier" value="<?= htmlspecialchars($search_term ?? '') ?>">
                </div>
                <div class="col-md-2"><button class="btn btn-primary mt-3 w-100" type="submit">Filter</button></div>
                <div class="col-md-2"><a href="purchase_orders.php" class="btn btn-secondary mt-3 w-100">Reset</a></div>
            </form>

            <div class="table-responsive">
                <table id="purchaseOrdersTable" class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>PO #</th><th>Status</th><th>Supplier</th><th>Invoice #</th><th>Total (Est.)</th><th>Created By</th><th>Material Request</th><th style="width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($orders) && $orders->num_rows > 0): while ($row = $orders->fetch_assoc()): ?>
                            <tr>
                                <td><?= displayOrDash($row['id']) ?></td>
                                <td>
                                    <?php $status = $row['status'] ?? ''; $badge = 'secondary';
                                    switch (strtolower($status)) {
                                        case 'pending': $badge = 'warning'; break;
                                        case 'fully_received': $badge = 'success'; break;
                                        case 'cancelled': $badge = 'danger'; break;
                                    } ?>
                                    <span class="badge bg-<?= $badge ?>"><?= ucfirst(str_replace('_', ' ', $status)) ?></span>
                                </td>
                                <td><?= displayOrDash($row['supplier_name'] ?? '') ?></td>
                                <td><?= displayOrDash($row['sales_invoice_no'] ?? '') ?></td>
                                <td><strong>₱<?= number_format($row['total_est'] ?? 0, 2) ?></strong></td>
                                <td><?= displayOrDash($row['created_by_username'] ?? '') ?></td>
                                <td><?= isset($row['request_id']) && $row['request_id'] ? 'MR-' . $row['request_id'] : '<span class="text-muted">-</span>' ?></td>
                                <td>
                                    <button type="button" class="btn btn-info btn-sm mb-1 w-100 view-po-btn" data-bs-toggle="modal" data-bs-target="#viewPOModal" data-po-id="<?= htmlspecialchars($row['id']) ?>"><i class="fas fa-eye"></i> View</button>
                                    <?php if ($row['status'] !== 'fully_received' && $row['status'] !== 'cancelled'): ?>
                                    <button type="button" class="btn btn-success btn-sm mb-1 w-100 receive-po-btn" data-bs-toggle="modal" data-bs-target="#receivePOModal" data-po-id="<?= htmlspecialchars($row['id']) ?>"><i class="fas fa-check-circle"></i> Receive</button>
                                    <?php endif; ?>
                                    <form action="purchase_order_delete.php?session_id=<?= session_id() ?>" method="POST" class="d-inline w-100" onsubmit="return confirm('Are you sure you want to permanently delete PO #<?= $row['id'] ?>?');">
                                        <input type="hidden" name="po_id" value="<?= htmlspecialchars($row['id']) ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm w-100"><i class="fas fa-trash-alt"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="8" class="text-center text-muted">No purchase orders found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="receivePOModal" tabindex="-1" aria-labelledby="receivePOModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header bg-primary text-white"><h5 class="modal-title" id="receivePOModalLabel">Receive Purchase Order</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body" id="receivePOModalBody"></div></div></div>
</div>

<div class="modal fade" id="viewPOModal" tabindex="-1" aria-labelledby="viewPOModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header bg-info text-white"><h5 class="modal-title" id="viewPOModalLabel">Purchase Order Details</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body" id="viewPOModalBody"></div></div></div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#purchaseOrdersTable').DataTable({"order": [[0, "desc"]], "pageLength": 10, "responsive": true});
    const sessionId = '<?= session_id() ?>';
    const showModal = (modalId, bodyId, url) => {
        $(bodyId).html('<div class="text-center my-5"><div class="spinner-border"></div><p class="mt-3">Loading...</p></div>');
        $.get(url, (data) => $(bodyId).html(data)).fail(() => $(bodyId).html('<div class="alert alert-danger">Failed to load content.</div>'));
    };
    $(document).on('click', '.receive-po-btn', function() {
        showModal('#receivePOModal', '#receivePOModalBody', `receive_po_modal_form.php?po_id=${$(this).data('po-id')}&session_id=${sessionId}`);
    });
    $(document).on('click', '.view-po-btn', function() {
        showModal('#viewPOModal', '#viewPOModalBody', `ajax_get_po_details.php?po_id=${$(this).data('po-id')}&session_id=${sessionId}`);
    });
});
</script>