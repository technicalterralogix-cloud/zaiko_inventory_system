<?php
// FILE: zaiko/views/dashboard.php (The View)
// All data is provided by the controller: dashboard.php
?>
<style>
  :root {
    --primary-color: #4361ee;
    --secondary-color: #3f37c9;
    --accent-color: #4895ef;
    --success-color: #4cc9f0;
    --warning-color: #f8961e;
    --danger-color: #f94144;
    --light-bg: #f8f9fa;
    --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  }

  .stat-card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
  }

  .stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--card-shadow);
  }

  .stat-card .card-body {
    padding: 1.5rem;
    color: white;
  }

  .stat-card .stat-icon {
    font-size: 2.5rem;
    opacity: 0.2;
    position: absolute;
    right: 20px;
    top: 20px;
  }

  .chart-container {
    height: 280px;
    position: relative;
    padding: 1rem;
  }

  .activity-item {
    border-left: 3px solid transparent;
    transition: all 0.3s ease;
    padding: 1rem 1.25rem;
  }

  .activity-item:hover {
    background-color: rgba(67, 97, 238, 0.05) !important;
    border-left-color: var(--primary-color);
  }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="container-fluid px-4">
  <div class="card border-0 shadow-lg overflow-hidden mt-4">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
      <div>
        <h2 class="mb-1"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h2>
        <p class="mb-0 opacity-75">Inventory & Activity Overview</p>
      </div>
      <div class="badge bg-white text-primary p-2 px-3 rounded-pill">
        <i class="bi bi-calendar-alt me-1"></i> <?= date('F j, Y') ?>
      </div>
    </div>

    <div class="card-body bg-light p-4">
      <div class="row mb-4 g-4">
        <div class="col-md-4">
          <div class="stat-card" style="background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);">
            <div class="card-body position-relative">
              <i class="bi bi-boxes stat-icon"></i>
              <h5 class="card-title mb-3">Total Stock on Hand</h5>
              <p class="card-text display-5 fw-bold mb-0"><?= number_format($stats['total_stock'] ?? 0) ?></p>
              <small class="opacity-75">Total units of all items</small>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="stat-card" style="background: linear-gradient(135deg, #f8961e 0%, #f3722c 100%);">
            <div class="card-body position-relative">
              <i class="bi bi-truck stat-icon"></i>
              <h5 class="card-title mb-3">Pending Deliveries</h5>
              <p class="card-text display-5 fw-bold mb-0"><?= number_format($pending_deliveries) ?></p>
              <small class="opacity-75">Awaiting processing</small>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="stat-card" style="background: linear-gradient(135deg, #f94144 0%, #d90429 100%);">
            <div class="card-body position-relative">
              <i class="bi bi-exclamation-triangle stat-icon"></i>
              <h5 class="card-title mb-3">Low Stock Alerts</h5>
              <p class="card-text display-5 fw-bold mb-0"><?= number_format($stats['low_stock_item_types'] ?? 0) ?></p>
              <small class="opacity-75">Item types needing attention</small>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
              <h5 class="mb-3"><i class="bi bi-chart-line text-primary me-2"></i>Inventory Movement (Last 7 Days)</h5>
              <div class="chart-container">
                <canvas id="lineChart"></canvas>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
              <h5 class="mb-3"><i class="bi bi-chart-pie text-warning me-2"></i>Inventory Status</h5>
              <div class="chart-container">
                <canvas id="pieChart"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4 mt-1">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <h5 class="mb-3"><i class="bi bi-bar-chart-steps text-success me-2"></i>Top 5 Most Stocked Items</h5>
              <div class="chart-container">
                <canvas id="barChart"></canvas>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <h5 class="mb-3"><i class="bi bi-exclamation-diamond-fill text-danger me-2"></i>Actionable Low Stock Items</h5>
              <div class="table-responsive" style="max-height: 300px;">
                <table class="table table-sm table-hover">
                  <thead>
                    <tr><th>Item Name</th><th>Current</th><th>Min</th></tr>
                  </thead>
                  <tbody>
                    <?php if (empty($low_stock_items)): ?>
                      <tr><td colspan="3" class="text-center text-muted">No items are low on stock.</td></tr>
                    <?php else: ?>
                      <?php foreach ($low_stock_items as $item): ?>
                        <tr>
                          <td><?= htmlspecialchars($item['name']) ?></td>
                          <td><span class="badge bg-danger"><?= htmlspecialchars($item['quantity']) ?></span></td>
                          <td><span class="badge bg-secondary"><?= htmlspecialchars($item['min_stock_level']) ?></span></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true } }
    };

    // Line Chart
    new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($movement_dates) ?>,
            datasets: [
                { label: 'Items Added', data: <?= json_encode($items_added_series) ?>, borderColor: '#4361ee', backgroundColor: 'rgba(67, 97, 238, 0.1)', fill: true, tension: 0.3 },
                { label: 'Items Removed', data: <?= json_encode(array_map('abs', $items_removed_series)) ?>, borderColor: '#f94144', backgroundColor: 'rgba(249, 65, 68, 0.1)', fill: true, tension: 0.3 }
            ]
        },
        options: { ...chartOptions, plugins: { legend: { display: true } } }
    });

    // Pie Chart
    new Chart(document.getElementById('pieChart'), {
        type: 'doughnut',
        data: {
            labels: ['Low Stock', 'Good Stock'],
            datasets: [{
                data: [
                    <?= (int)($stats['low_stock_item_types'] ?? 0) ?>,
                    <?= max(0, (int)($stats['total_item_types'] ?? 0) - (int)($stats['low_stock_item_types'] ?? 0)) ?>
                ],
                backgroundColor: ['#f94144', '#4361ee'],
                borderWidth: 0
            }]
        },
        options: { ...chartOptions, cutout: '70%' }
    });

    // Bar Chart
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($top_items_labels) ?>,
            datasets: [{
                label: 'Quantity',
                data: <?= json_encode($top_items_data) ?>,
                backgroundColor: '#4cc9f0'
            }]
        },
        options: { ...chartOptions, indexAxis: 'y' }
    });
  });
</script>