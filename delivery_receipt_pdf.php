<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'includes/db.php';
include 'includes/auth.php';

$id = (int)$_GET['id'];

// 1. Get delivery receipt data
$receipt_stmt = $conn->prepare("
    SELECT dr.*, u.username as prepared_by_name 
    FROM delivery_receipts dr 
    LEFT JOIN users u ON dr.prepared_by = u.id 
    WHERE dr.delivery_number = ?
");
$receipt_stmt->bind_param("i", $id);
$receipt_stmt->execute();
$receipt = $receipt_stmt->get_result()->fetch_assoc();
$receipt_stmt->close();

if (!$receipt) {
    die('Delivery receipt not found');
}

// 2. Get delivered items
$items_stmt = $conn->prepare("
    SELECT 
        COALESCE(mi.sku, 'No SKU') AS item_sku,
        COALESCE(mi.name, di.item_description, 'No Name') AS item_name,
        di.serial_number AS serial_numbers,
        COALESCE(mi.description, di.item_description, '') AS item_description,
        COALESCE(di.unit, mi.unit, 'pc') AS unit,
        di.ordered,
        di.delivered
    FROM
        delivered_items di
    LEFT JOIN
        items i ON di.item_id = i.id
    LEFT JOIN
        master_items mi ON i.master_item_id = mi.id
    WHERE
        di.delivery_number = ?
    ORDER BY
        di.id ASC
");
$items_stmt->bind_param("i", $id);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Delivery Receipt #<?= $receipt['delivery_number'] ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; font-size: 12px; }
        .receipt-container { width: 210mm; margin: auto; padding: 10mm; box-sizing: border-box; background: #fff; }
        .header { text-align: center; margin-bottom: 10px; }
        .logo-container { display: flex; align-items: center; justify-content: center; margin-bottom: 5px; }
        .logo { height: 20mm; max-width: 50mm; }
        .header-text { margin-left: 10px; text-align: left; }
        .company-name { font-size: 14px; font-weight: bold; color: #1a5276; margin: 0; }
        .company-address { font-size: 10px; margin: 0; }
        .copy-label { font-size: 12px; margin: 5px 0; padding: 2px 6px; background: #1a5276; color: #fff; border-radius: 3px; display: inline-block; }
        .receipt-title { font-size: 14px; margin: 5px 0; color: #1a5276; font-weight: bold; }
        .receipt-info { margin-bottom: 10px; padding: 5px; border: 1px solid #ddd; border-radius: 3px; }
        .info-row { display: flex; margin-bottom: 2px; }
        .info-label { width: 35mm; font-weight: bold; color: #1a5276; }

        /* Table styling */
        .items-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .items-table th, .items-table td { border: 1px solid #ddd; padding: 4px; }
        .items-table th { background: #1a5276; color: #fff; font-weight: bold; }
        .items-table tr:nth-child(even) { background: #f9f9f9; }
        .items-table thead { display: table-header-group; }
        .items-table tfoot { display: table-row-group; }
        .items-table tr { page-break-inside: avoid; }

        .total-row { font-weight: bold; background: #d4e6f1 !important; }

        .signature-area { margin-top: 15px; display: flex; justify-content: space-between; }
        .signature-box { width: 45%; border-top: 1px solid #1a5276; text-align: center; padding-top: 5px; font-size: 11px; }
        .footer { margin-top: 10px; font-size: 9px; text-align: center; color: #666; line-height: 1.3; }
        .footer strong { color: #1a5276; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    <div id="pdf-content">
        <?php 
        $copies = ['COMPANY', 'CUSTOMER'];
        foreach ($copies as $index => $copy_type): 
        ?>
        <div class="receipt-container">
            <div class="header">
                <div class="logo-container">
                    <img src="assets/terralogix2.png" class="logo">
                    <div class="header-text">
                        <div class="company-name">TERRALOGIX CORPORATION</div>
                        <div class="company-address">Door 103, LMGG Building, Mabini-Avanceña St., Davao City</div>
                    </div>
                </div>
                <div class="copy-label"><?= $copy_type ?> COPY</div>
                <div class="receipt-title">DELIVERY RECEIPT</div>
            </div>
            <div class="receipt-info">
                <div class="info-row"><div class="info-label">Delivery Number:</div><div><?= htmlspecialchars($receipt['delivery_number']) ?></div></div>
                <div class="info-row"><div class="info-label">Delivery Date:</div><div><?= date('F j, Y', strtotime($receipt['date'])) ?></div></div>
                <div class="info-row"><div class="info-label">Company Name:</div><div><?= htmlspecialchars($receipt['client']) ?></div></div>
                <div class="info-row"><div class="info-label">Project:</div><div><?= htmlspecialchars($receipt['project']) ?></div></div>
                <div class="info-row"><div class="info-label">Address:</div><div><?= htmlspecialchars($receipt['location']) ?></div></div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Item</th>
                        <th>Serial Number</th>
                        <th>Description</th>
                        <th>Unit</th>
                        <th>Qty Ordered</th>
                        <th>Qty Delivered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $items_stmt->execute();
                    $items = $items_stmt->get_result();
                    $total_qty = 0;
                    while ($item = $items->fetch_assoc()): 
                        $total_qty += (float)$item['delivered'];
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($item['item_sku'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($item['item_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($item['serial_numbers'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($item['item_description'] ?? '-') ?></td>
                            <td><?= ($item['unit'] && $item['unit'] != '0') ? htmlspecialchars($item['unit']) : 'pc' ?></td>
                            <td><?= number_format($item['ordered'], 2) ?></td>
                            <td><?= number_format($item['delivered'], 2) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr class="total-row">
                        <td colspan="6">TOTAL QUANTITY DELIVERED</td>
                        <td><strong><?= number_format($total_qty, 2) ?></strong></td>
                    </tr>
                </tbody>
            </table>

            <div class="signature-area">
                <div class="signature-box">
                    Prepared by:<br>
                    <?= htmlspecialchars($receipt['prepared_by_name']) ?><br>
                    <span style="font-weight: normal;">(Signature over printed name)</span>
                </div>
                <div class="signature-box">
                    Checked & Received by:<br>
                    <?= htmlspecialchars($receipt['received_by']) ?><br>
                    <span style="font-weight: normal;">(Signature over printed name)</span>
                </div>
            </div>

            <div class="footer">
                <p><strong>TERRALOGIX DELIVERY RECEIPT #<?= $receipt['delivery_number'] ?></strong> | Generated on <?= date('m/d/Y h:i A') ?></p>
                <p>Any shortage/damage must be notified within 24 hours. Complaints accepted in writing within 30 days.</p>
                <p>No returns without prior authorization. Contact: 082-3312456, 0919 074 0758 | info@terralogixcorp.com</p>
            </div>
        </div>
        <?php if ($index === 0): ?><div class="page-break"></div><?php endif; ?>
        <?php endforeach; ?>
    </div>

    <script>
        window.onload = function() {
            const element = document.getElementById('pdf-content');
            const opt = {
                margin: [5, 5, 5, 5],
                filename: 'delivery_receipt_<?= $receipt['delivery_number'] ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css'] }
            };
            html2pdf().set(opt).from(element).save().then(() => {
                window.close();
            });
        };
    </script>
</body>
</html>
