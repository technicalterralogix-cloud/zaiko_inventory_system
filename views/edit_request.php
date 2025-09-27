<?php
require_once '../includes/header.php';
require_once '../classes/User.php';
require_once '../classes/Supplier.php';
require_once '../classes/Item.php';
require_once '../classes/MaterialsRequest.php';

$user = new User();
if (!$user->isLoggedIn()) {
    header('Location: ./login.php');
    exit;
}

$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($request_id === 0) {
    die("Invalid request ID.");
}

$materialsRequest = new MaterialsRequest();
$request = $materialsRequest->getRequestById($request_id);
$request_items = $materialsRequest->getRequestItemsById($request_id);

$supplier = new Supplier();
$suppliers = $supplier->getSuppliers();
$item = new Item();
$master_items = $item->getMasterItems();
?>

<div class="container">
    <h2>Edit Materials Request</h2>
    <form id="request-form" action="../scripts/update_request.php" method="post">
        <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="supplier" class="form-label">Supplier (Optional)</label>
                <select id="supplier" name="supplier_id" class="form-control">
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $sup) : ?>
                        <option value="<?php echo htmlspecialchars($sup['id']); ?>" <?php echo ($sup['id'] == $request['supplier_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sup['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="request_date" class="form-label">Request Date</label>
                <input type="date" id="request_date" name="request_date" class="form-control" value="<?php echo date('Y-m-d', strtotime($request['request_date'])); ?>" required>
            </div>
            <div class="col-md-2">
                <label for="tax_rate" class="form-label">Tax Rate</label>
                <div class="input-group">
                    <input type="number" id="tax_rate" name="tax_rate" class="form-control" value="12" min="0" step="0.01">
                    <span class="input-group-text">%</span>
                </div>
            </div>
        </div>

        <h4>Items Requested</h4>
        <table class="table table-bordered" id="items-table">
            <thead>
                <tr>
                    <th style="width: 25%;">Item Name</th>
                    <th>SKU</th>
                    <th style="width: 35%;">Description</th>
                    <th>Unit</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Taxable</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($request_items as $index => $req_item) : ?>
                    <tr>
                        <td>
                            <select name="items[<?php echo $index; ?>][id]" class="form-control item-select" onchange="fetchItemDetails(this, <?php echo $index; ?>)">
                                <option value="">Select Item</option>
                                <?php foreach ($master_items as $master_item) : ?>
                                    <option value="<?php echo $master_item['id']; ?>" data-details='<?php echo json_encode($master_item); ?>' <?php echo ($master_item['id'] == $req_item['master_item_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($master_item['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="items[<?php echo $index; ?>][sku]" class="form-control" value="<?php echo htmlspecialchars($req_item['sku']); ?>" readonly></td>
                        <td><input type="text" name="items[<?php echo $index; ?>][description]" class="form-control" value="<?php echo htmlspecialchars($req_item['description']); ?>" readonly></td>
                        <td><input type="text" name="items[<?php echo $index; ?>][unit]" class="form-control" value="<?php echo htmlspecialchars($req_item['unit']); ?>" readonly></td>
                        <td><input type="number" name="items[<?php echo $index; ?>][quantity]" class="form-control quantity" min="1" value="<?php echo htmlspecialchars($req_item['quantity']); ?>" oninput="calculateRow(<?php echo $index; ?>)"></td>
                        <td><input type="number" name="items[<?php echo $index; ?>][price]" class="form-control price" step="0.01" value="<?php echo htmlspecialchars($req_item['price']); ?>" oninput="calculateRow(<?php echo $index; ?>)"></td>
                        <td><input type="checkbox" name="items[<?php echo $index; ?>][taxable]" class="form-check-input taxable" onchange="calculateRow(<?php echo $index; ?>)" <?php echo $req_item['taxable'] ? 'checked' : ''; ?>></td>
                        <td><input type="text" name="items[<?php echo $index; ?>][total]" class="form-control total" value="<?php echo htmlspecialchars($req_item['total']); ?>" readonly></td>
                        <td><button type="button" class="btn btn-danger" onclick="removeRow(this)">Remove</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <button type="button" class="btn btn-primary" onclick="addRow()">Add Row</button>
        <button type="reset" class="btn btn-secondary">Reset</button>
        
        <input type="hidden" name="total_amount_nontaxed" id="hidden-total-nontaxed" value="<?php echo $request['total_amount_nontaxed']; ?>">
        <input type="hidden" name="total_tax_amount" id="hidden-tax-amount" value="<?php echo $request['total_tax_amount']; ?>">
        <input type="hidden" name="grand_total_amount" id="hidden-grand-total" value="<?php echo $request['grand_total_amount']; ?>">

        <button type="submit" class="btn btn-success mt-3">Update Request</button>
    </form>
</div>

<script>
    let itemIndex = <?php echo count($request_items); ?>;
    const masterItems = <?php echo json_encode($master_items); ?>;

    function addRow() {
        const tableBody = document.getElementById('items-table').getElementsByTagName('tbody')[0];
        const newRow = tableBody.insertRow();
        newRow.innerHTML = `
            <td>
                <select name="items[${itemIndex}][id]" class="form-control item-select" onchange="fetchItemDetails(this, ${itemIndex})">
                    <option value="">Select Item</option>
                    ${masterItems.map(item => `<option value="${item.id}" data-details='${JSON.stringify(item)}'>${item.name}</option>`).join('')}
                </select>
            </td>
            <td><input type="text" name="items[${itemIndex}][sku]" class="form-control" readonly></td>
            <td><input type="text" name="items[${itemIndex}][description]" class="form-control" readonly></td>
            <td><input type="text" name="items[${itemIndex}][unit]" class="form-control" readonly></td>
            <td><input type="number" name="items[${itemIndex}][quantity]" class="form-control quantity" min="1" value="1" oninput="calculateRow(${itemIndex})"></td>
            <td><input type="number" name="items[${itemIndex}][price]" class="form-control price" step="0.01" oninput="calculateRow(${itemIndex})"></td>
            <td><input type="checkbox" name="items[${itemIndex}][taxable]" class="form-check-input taxable" onchange="calculateRow(${itemIndex})" checked></td>
            <td><input type="text" name="items[${itemIndex}][total]" class="form-control total" readonly></td>
            <td><button type="button" class="btn btn-danger" onclick="removeRow(this)">Remove</button></td>
        `;
        itemIndex++;
    }
</script>
<?php require_once '../includes/footer.php'; ?>