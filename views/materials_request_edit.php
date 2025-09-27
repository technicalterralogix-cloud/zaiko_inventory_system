<?php
// Variables available from the controller:
// $page_title, $request, $items, $_SESSION['csrf_token']
?>
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-control .item {
        color: #000;
    }
    .total-cell {
        font-weight: bold;
    }
</style>

<div class="container-fluid mt-4">
    <div class="card shadow">
        <div class="card-header bg-warning text-dark">
            <h3 class="card-title mb-0"><i class="fas fa-edit me-2"></i><?= htmlspecialchars($page_title) ?></h3>
        </div>
        <div class="card-body">
            <form action="materials_request_update.php?session_id=<?= session_id() ?>" method="post" id="edit-request-form">
                <input type="hidden" name="request_id" value="<?= htmlspecialchars($request['id']) ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="row mb-4 p-3 bg-light border rounded">
                    <div class="col-md-4">
                        <strong>Requester:</strong> <?= htmlspecialchars($request['requester_username']) ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Request Date:</strong> <?= date('M d, Y h:i A', strtotime($request['request_date'])) ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Status:</strong> <span class="badge bg-warning text-dark"><?= ucfirst($request['status']) ?></span>
                    </div>
                </div>

                <h4 class="mb-3">Requested Items</h4>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 25%;">Item Name</th>
                                <th>Description</th>
                                <th>SKU</th>
                                <th style="width: 100px;">Qty</th>
                                <th style="width: 130px;">Unit Price</th>
                                <th style="width: 80px;" class="text-center">VAT-ex</th>
                                <th style="width: 140px;">Total</th>
                                <th style="width: 60px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="items-container">
                            <?php foreach ($items as $index => $item): ?>
                                <tr class="item-row">
                                    <input type="hidden" name="items[<?= $index ?>][id]" value="<?= htmlspecialchars($item['id']) ?>">
                                    <td><?= htmlspecialchars($item['item_name']) ?></td>
                                    <td><?= htmlspecialchars($item['item_description']) ?></td>
                                    <td><?= htmlspecialchars($item['sku']) ?></td>
                                    <td><input type="number" class="form-control quantity" name="items[<?= $index ?>][quantity]" value="<?= htmlspecialchars($item['quantity']) ?>" min="0.01" step="0.01" required></td>
                                    <td><input type="number" class="form-control unit-price" name="items[<?= $index ?>][price]" value="<?= htmlspecialchars($item['price']) ?>" min="0.00" step="0.01" required></td>
                                    <td class="text-center"><input class="form-check-input taxable" type="checkbox" name="items[<?= $index ?>][taxable]" value="1" <?= $item['taxable'] ? 'checked' : '' ?>></td>
                                    <td class="total-cell">₱<?= number_format($item['price'] * $item['quantity'] * ($item['taxable'] ? 1.12 : 1), 2) ?></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-sm remove-item-btn"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card mt-4">
                     <div class="card-header">
                        <h5><i class="fas fa-plus-circle me-2"></i>Add New Item to Request</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                 <label for="item-search" class="form-label">Search for an item by name or SKU</label>
                                <select id="item-search" placeholder="Start typing to search..."></select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save me-2"></i>Save Changes</button>
                    <a href="materials_request_admin.php" class="btn btn-secondary btn-lg">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemsContainer = document.getElementById('items-container');
    let newItemIndex = <?= count($items) ?>;

    // --- Function to update totals ---
    const updateRowTotal = (row) => {
        const qty = parseFloat(row.querySelector('.quantity').value) || 0;
        const price = parseFloat(row.querySelector('.unit-price').value) || 0;
        const isTaxable = row.querySelector('.taxable').checked;
        const total = qty * price * (isTaxable ? 1.12 : 1);
        row.querySelector('.total-cell').textContent = '₱' + total.toFixed(2);
    };

    // --- Event Delegation for item rows ---
    itemsContainer.addEventListener('input', function(e) {
        if (e.target.matches('.quantity, .unit-price, .taxable')) {
            const row = e.target.closest('.item-row');
            updateRowTotal(row);
        }
    });

    itemsContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-item-btn')) {
            const row = e.target.closest('.item-row');
            const hiddenIdInput = row.querySelector('input[name*="[id]"]');

            if (hiddenIdInput && hiddenIdInput.value > 0) {
                // For existing items, hide and mark for deletion
                row.style.display = 'none';
                const deleteInput = document.createElement('input');
                deleteInput.type = 'hidden';
                deleteInput.name = hiddenIdInput.name.replace('[id]', '[delete]');
                deleteInput.value = '1';
                row.appendChild(deleteInput);
            } else {
                // For newly added items, just remove from DOM
                row.remove();
            }
        }
    });

    // --- Tom Select for searching and adding items ---
    new TomSelect('#item-search', {
        valueField: 'id',
        labelField: 'name',
        searchField: ['name', 'sku'],
        maxItems: 1,
        load: (query, callback) => {
            if (query.length < 2) return callback();
            fetch(`ajax_search_master_items.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(json => {
                    callback(json.items.map(item => ({
                        id: item.id,
                        name: item.name,
                        sku: item.sku,
                        description: item.description,
                        unit: item.unit,
                        price: item.unit_price,
                        supplier: item.supplier
                    })));
                }).catch(() => callback());
        },
        render: {
            option: (data, escape) => `<div>
                <span class="fw-bold">${escape(data.name)}</span>
                <small class="d-block text-muted">SKU: ${escape(data.sku)} | Unit: ${escape(data.unit)} | Price: ₱${parseFloat(data.price).toFixed(2)}</small>
            </div>`,
            item: (data, escape) => `<div>${escape(data.name)}</div>`
        },
        onChange: (value) => {
            if (!value) return;
            const selectedItem = tomSelect.options[value];
            addNewItemRow(selectedItem);
            tomSelect.clear();
            tomSelect.blur();
        }
    });

    const tomSelect = document.getElementById('item-search').tomselect;

    const addNewItemRow = (itemData) => {
        const index = 'new_' + newItemIndex++;
        const newRow = document.createElement('tr');
        newRow.className = 'item-row table-success'; // Highlight new rows
        newRow.innerHTML = `
            <input type="hidden" name="items[${index}][id]" value="0">
            <input type="hidden" name="items[${index}][master_item_id]" value="${itemData.id}">
            <input type="hidden" name="items[${index}][name]" value="${itemData.name}">
            <input type="hidden" name="items[${index}][description]" value="${itemData.description}">
            <input type="hidden" name="items[${index}][sku]" value="${itemData.sku}">
            <input type="hidden" name="items[${index}][unit]" value="${itemData.unit}">

            <td>${itemData.name}</td>
            <td>${itemData.description}</td>
            <td>${itemData.sku}</td>
            <td><input type="number" class="form-control quantity" name="items[${index}][quantity]" value="1" min="0.01" step="0.01" required></td>
            <td><input type="number" class="form-control unit-price" name="items[${index}][price]" value="${parseFloat(itemData.price).toFixed(2)}" min="0.00" step="0.01" required></td>
            <td class="text-center"><input class="form-check-input taxable" type="checkbox" name="items[${index}][taxable]" value="1" checked></td>
            <td class="total-cell"></td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm remove-item-btn"><i class="fas fa-trash"></i></button>
            </td>
        `;
        itemsContainer.appendChild(newRow);
        updateRowTotal(newRow);
    };
});
</script>