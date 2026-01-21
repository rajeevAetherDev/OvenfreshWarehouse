<?php
/**
 * Dashboard - Overview Page
 */
require_once __DIR__ . '/../includes/api.php';

// Fetch dashboard data
$inventoryBalance = apiRequest('/inventory/balance');
$productionOrders = apiRequest('/production/orders?status=IN_PROGRESS');
$recentLedger = apiRequest('/inventory/ledger?limit=10');
?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary">
            <i class="ti ti-box"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value" x-data="{ count: 0 }" x-init="
                fetch('/api/dashboard/stats.php?metric=total_items')
                    .then(r => r.json())
                    .then(d => count = d.value || 0)
            " x-text="count">-</div>
            <div class="stat-label">Total SKUs</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon success">
            <i class="ti ti-package"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value" id="total-lots">-</div>
            <div class="stat-label">Active Lots</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon warning">
            <i class="ti ti-clock"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value" id="expiring-soon">-</div>
            <div class="stat-label">Expiring in 7 Days</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon info">
            <i class="ti ti-timeline"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value" id="active-production">-</div>
            <div class="stat-label">Active Production</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Stock Movement Trend</h3>
                <p class="card-subtitle">Last 30 days</p>
            </div>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary" onclick="updateMovementChart('week')">Week</button>
                <button class="btn btn-sm btn-primary" onclick="updateMovementChart('month')">Month</button>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="movementChart"></canvas>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Stock by Category</h3>
                <p class="card-subtitle">Current distribution</p>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
</div>

<!-- Production & Alerts Row -->
<div class="grid grid-2">
    <!-- Active Production Orders -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Active Production Orders</h3>
            <a href="index.php?page=production" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="table-container">
            <table id="production-table">
                <thead>
                    <tr>
                        <th>Batch ID</th>
                        <th>Recipe</th>
                        <th>Status</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (isset($productionOrders['data']) && count($productionOrders['data']) > 0): ?>
                        <?php foreach (array_slice($productionOrders['data'], 0, 5) as $order): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($order['batch_id'] ?? '-') ?></code></td>
                            <td><?= htmlspecialchars($order['recipe_name'] ?? 'Unknown') ?></td>
                            <td><?= getStatusBadge($order['status'] ?? 'UNKNOWN') ?></td>
                            <td>
                                <div style="background:#eee;height:8px;border-radius:4px;overflow:hidden;">
                                    <div style="background:var(--primary);height:100%;width:<?= rand(20, 80) ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No active production orders</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Alerts & Notifications -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Alerts</h3>
            <span class="badge badge-warning">3 Active</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <div class="alert alert-warning" style="margin:0;">
                <i class="ti ti-alert-triangle"></i>
                <div>
                    <strong>Low Stock Alert</strong>
                    <p style="margin:0;font-size:0.875rem;">5 items below reorder point</p>
                </div>
            </div>
            <div class="alert alert-error" style="margin:0;">
                <i class="ti ti-clock"></i>
                <div>
                    <strong>Expiry Warning</strong>
                    <p style="margin:0;font-size:0.875rem;">12 lots expiring within 48 hours</p>
                </div>
            </div>
            <div class="alert alert-info" style="margin:0;">
                <i class="ti ti-package"></i>
                <div>
                    <strong>Pending QC</strong>
                    <p style="margin:0;font-size:0.875rem;">3 GRNs awaiting quality check</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Recent Inventory Movements</h3>
        <a href="index.php?page=audit" class="btn btn-sm btn-secondary">View Full Ledger</a>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Type</th>
                    <th>Item</th>
                    <th>Lot</th>
                    <th>Qty</th>
                    <th>From → To</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($recentLedger['data']) && count($recentLedger['data']) > 0): ?>
                    <?php foreach ($recentLedger['data'] as $entry): ?>
                    <tr>
                        <td><?= formatDateTime($entry['created_at'] ?? null) ?></td>
                        <td><?= getStatusBadge($entry['movement_type'] ?? 'UNKNOWN') ?></td>
                        <td><?= htmlspecialchars($entry['item_name'] ?? '-') ?></td>
                        <td><code><?= htmlspecialchars($entry['barcode'] ?? '-') ?></code></td>
                        <td class="<?= ($entry['qty_delta'] ?? 0) > 0 ? 'text-success' : 'text-danger' ?>">
                            <?= ($entry['qty_delta'] ?? 0) > 0 ? '+' : '' ?><?= formatNumber($entry['qty_delta'] ?? 0, 4) ?>
                        </td>
                        <td><?= htmlspecialchars(($entry['from_location'] ?? '-') . ' → ' . ($entry['to_location'] ?? '-')) ?></td>
                        <td><?= htmlspecialchars($entry['user_name'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No recent movements</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Movement Chart
    createLineChart('movementChart', 
        ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        [120, 190, 130, 150, 180, 90, 110],
        'Movements'
    );
    
    // Initialize Category Chart
    createDoughnutChart('categoryChart',
        ['Raw Materials', 'Semi-Finished', 'Finished Goods', 'Packaging'],
        [40, 25, 25, 10]
    );
    
    // Load real stats
    fetch('/api/dashboard/stats.php')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('total-lots').textContent = data.data.totalLots || 0;
                document.getElementById('expiring-soon').textContent = data.data.expiringSoon || 0;
                document.getElementById('active-production').textContent = data.data.activeProduction || 0;
            }
        })
        .catch(() => {
            document.getElementById('total-lots').textContent = '0';
            document.getElementById('expiring-soon').textContent = '0';
            document.getElementById('active-production').textContent = '0';
        });
});

function updateMovementChart(period) {
    // Fetch new data based on period
    console.log('Updating chart for:', period);
}
</script>

