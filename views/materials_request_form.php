<?php
// Global variables available from the controller: $suppliers_list, $_SESSION['csrf_token']
?>
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .total-cell, .grand-total-cell { font-weight: bold; }
    .ts-control .item { color: #000; } /* Style for selected item in search box */
</style>

<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h3 class="card-title mb-0">Materials Request Form</h3>
    </div>
    <div class="card-body">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <form method="POST" action="materials_request_save.php" id="request-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="supplier_id" class="form-label">Supplier (Optional)</label>
                    <select class="form-select" id="supplier_id" name="supplier_id">
                        <option value="">-- Select Supplier --</option>
                        <?php foreach ($suppliers_list as $supplier): ?>
                            <option value="<?= $supplier['id'] ?>"><?= htmlspecialchars($supplier['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="request_date" class="form-label">Request Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="request_date" name="request_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="tax_rate" class="form-label">Default Tax Rate</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="tax_rate" name="tax_rate" value="12" step="0.01" min="0" required>
                        <span class="input-group-text">%</span>
                    </div>
                </div>
            </div>

            <div class="card my-4">
                <div class="card-body bg-light">
                    <label for="item-search" class="form-label fw-bold">Search to add an item</label>
                    <select id="item-search" placeholder="Start typing item name or SKU..."></select>
                </div>
            </div>

            <h5 class="mb-3">Items Requested</h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="requestItemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 25%;">Item Name</th>
                            <th>Description</th>
                            <th>SKU</th>
                            <th style="width: 100px;">Qty</th>
                            <th style="width: 130px;">Unit Price</th>
                            <th style="width: 80px;" class="text-center">Taxable</th>
                            <th style="width: 140px;">Total</th>
                            <th style="width: 60px;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="items-container">
                        </tbody>
                    <tfoot>
                        <tr>
                           <td colspan="6" class="text-end"><strong>Subtotal (Non-Taxable):</strong></td>
                           <td class="grand-total-cell" id="subtotal-nontaxed">₱0.00</td>
                           <td></td>
                        </tr>
                        <tr>
                           <td colspan="6" class="text-end"><strong>Tax Amount:</strong></td>
                           <td class="grand-total-cell" id="total-tax">₱0.00</td>
                           <td></td>
                        </tr>
                        <tr>
                           <td colspan="6" class="text-end"><strong>Grand Total:</strong></td>
                           <td class="grand-total-cell" id="grand-total">₱0.00</td>
                           <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="reset" class="btn btn-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemsContainer = document.getElementById('items-container');
    let itemIndex = 0;

    const calculateGrandTotals = () => {
        let subtotalNonTaxed = 0;
        let totalTax = 0;
        
        itemsContainer.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.quantity-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const isTaxable = row.querySelector('.taxable-input').checked;
            const subtotal = qty * price;
            
            if (isTaxable) {
                totalTax += subtotal * 0.12;
            }
            subtotalNonTaxed += subtotal;
        });

        const grandTotal = subtotalNonTaxed + totalTax;

        document.getElementById('subtotal-nontaxed').textContent = '₱' + subtotalNonTaxed.toFixed(2);
        document.getElementById('total-tax').textContent = '₱' + totalTax.toFixed(2);
        document.getElementById('grand-total').textContent = '₱' + grandTotal.toFixed(2);
    };

    const updateRowTotal = (row) => {
        const qty = parseFloat(row.querySelector('.quantity-input').value) || 0;
        const price = parseFloat(row.querySelector('.price-input').value) || 0;
        const isTaxable = row.querySelector('.taxable-input').checked;
        const total = qty * price * (isTaxable ? 1.12 : 1);
        row.querySelector('.total-cell').textContent = '₱' + total.toFixed(2);
        calculateGrandTotals();
    };
    
    itemsContainer.addEventListener('input', e => {
        if (e.target.matches('.quantity-input, .price-input, .taxable-input')) {
            updateRowTotal(e.target.closest('.item-row'));
        }
    });

    itemsContainer.addEventListener('click', e => {
        if (e.target.closest('.remove-row-btn')) {
            e.target.closest('.item-row').remove();
            calculateGrandTotals();
        }
    });

    const tomSelect = new TomSelect('#item-search', {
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
                        id: item.id, name: item.name, sku: item.sku,
                        description: item.description, unit: item.unit, price: item.unit_price,
                        supplier: item.supplier, category: item.category
                    })));
                }).catch(() => callback());
        },
        render: {
            option: (data, escape) => `<div><span class="fw-bold">${escape(data.name)}</span><small class="d-block text-muted">SKU: ${escape(data.sku || 'N/A')} | Price: ₱${parseFloat(data.price).toFixed(2)}</small></div>`,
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

    const addNewItemRow = (itemData) => {
        const index = itemIndex++;
        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <input type="hidden" name="items[${index}][master_item_id]" value="${itemData.id}">
            <input type="hidden" name="items[${index}][name]" value="${itemData.name}">
            <input type="hidden" name="items[${index}][sku]" value="${itemData.sku || ''}">
            <input type="hidden" name="items[${index}][description]" value="${itemData.description || ''}">
            <input type="hidden" name="items[${index}][unit]" value="${itemData.unit || ''}">
            <input type="hidden" name="items[${index}][category]" value="${itemData.category || ''}">
            
            <td>${itemData.name}</td>
            <td>${itemData.description || ''}</td>
            <td>${itemData.sku || ''}</td>
            
            <td><input type="number" class="form-control quantity-input" name="items[${index}][qty]" value="1" min="1" step="1" required></td>
            
            <td><input type="number" class="form-control price-input" name="items[${index}][price]" value="${Math.round(parseFloat(itemData.price))}" min="0" step="1" required></td>
            
            <td class="text-center"><input class="form-check-input taxable-input" type="checkbox" name="items[${index}][taxable]" value="1" checked></td>
            <td class="total-cell"></td>
            <td class="text-center"><button type="button" class="btn btn-danger btn-sm remove-row-btn"><i class="fas fa-trash"></i></button></td>
        `;
        itemsContainer.appendChild(newRow);
        updateRowTotal(newRow);
    };

    document.getElementById('request-form').addEventListener('reset', () => {
        itemsContainer.innerHTML = '';
        calculateGrandTotals();
    });
});
</script>