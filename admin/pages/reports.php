<?php
/**
 * Reports & Analytics Page
 * Real-time stock status, visualizations, actual vs ideal
 */
require_once __DIR__ . '/../includes/api.php';

$section = $_GET['section'] ?? 'stock';
?>

<div x-data="reportsPage()" x-init="loadData()">
    <!-- Sub Navigation -->
    <div class="tabs" style="margin-bottom:var(--space-lg);">
        <a href="?page=reports&section=stock" class="tab <?= $section === 'stock' ? 'active' : '' ?>">
            <i class="ti ti-package"></i> Stock Status
        </a>
        <a href="?page=reports&section=movement" class="tab <?= $section === 'movement' ? 'active' : '' ?>">
            <i class="ti ti-arrows-exchange"></i> Movements
        </a>
        <a href="?page=reports&section=expiry" class="tab <?= $section === 'expiry' ? 'active' : '' ?>">
            <i class="ti ti-clock"></i> Expiry
        </a>
        <a href="?page=reports&section=variance" class="tab <?= $section === 'variance' ? 'active' : '' ?>">
            <i class="ti ti-chart-dots"></i> Actual vs Ideal
        </a>
        <a href="?page=reports&section=consumption" class="tab <?= $section === 'consumption' ? 'active' : '' ?>">
            <i class="ti ti-flame"></i> Consumption
        </a>
    </div>
    
    <?php if ($section === 'stock'): ?>
    <!-- Real-time Stock Status -->
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Stock Value by Category</h3>
            </div>
            <div class="chart-container">
                <canvas id="stockByCategoryChart"></canvas>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Stock Levels</h3>
            </div>
            <div class="chart-container">
                <canvas id="stockLevelsChart"></canvas>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Real-time Inventory Balance</h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary" onclick="printTable('stock-table')">
                    <i class="ti ti-printer"></i> Print
                </button>
                <button class="btn btn-sm btn-secondary" onclick="exportToCSV('stock-table', 'stock-balance.csv')">
                    <i class="ti ti-download"></i> Export
                </button>
            </div>
        </div>
        
        <div class="data-table-controls">
            <input type="text" placeholder="Search items..." x-model="stockSearch" @input="filterStock()">
            <select x-model="locationFilter" @change="filterStock()">
                <option value="">All Locations</option>
                <template x-for="loc in locations" :key="loc.location_id">
                    <option :value="loc.location_id" x-text="loc.name"></option>
                </template>
            </select>
            <select x-model="categoryFilter" @change="filterStock()">
                <option value="">All Categories</option>
                <template x-for="cat in categories" :key="cat.category_id">
                    <option :value="cat.category_id" x-text="cat.name"></option>
                </template>
            </select>
        </div>
        
        <div class="table-container">
            <table id="stock-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Lot</th>
                        <th>QC Status</th>
                        <th>Expiry</th>
                        <th>On Hand</th>
                        <th>Reserved</th>
                        <th>Available</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="row in filteredStock" :key="row.id">
                        <tr :class="{ 'text-danger': isLowStock(row), 'text-warning': isExpiringSoon(row) }">
                            <td>
                                <strong x-text="row.item_name"></strong>
                                <br><small class="text-muted" x-text="row.item_sku"></small>
                            </td>
                            <td x-text="row.category_name || '-'"></td>
                            <td x-text="row.location_name"></td>
                            <td><code x-text="row.barcode"></code></td>
                            <td>
                                <span class="badge" :class="getQcBadge(row.qc_status)" x-text="row.qc_status"></span>
                            </td>
                            <td>
                                <span :class="{ 'text-danger': isExpiringSoon(row) }" x-text="row.expiry_date || '-'"></span>
                            </td>
                            <td x-text="formatNumber(row.qty_on_hand) + ' ' + row.uom"></td>
                            <td x-text="formatNumber(row.qty_reserved) + ' ' + row.uom"></td>
                            <td>
                                <strong x-text="formatNumber(row.qty_on_hand - row.qty_reserved) + ' ' + row.uom"></strong>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php elseif ($section === 'movement'): ?>
    <!-- Movement Report -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Inventory Movements</h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary" onclick="exportToCSV('movement-table', 'movements.csv')">
                    <i class="ti ti-download"></i> Export
                </button>
            </div>
        </div>
        
        <div class="data-table-controls">
            <div class="d-flex gap-1">
                <input type="date" x-model="dateFrom" @change="filterMovements()">
                <span class="text-muted" style="align-self:center;">to</span>
                <input type="date" x-model="dateTo" @change="filterMovements()">
            </div>
            <div class="d-flex gap-1">
                <select x-model="movementTypeFilter" @change="filterMovements()">
                    <option value="">All Types</option>
                    <option value="PUTAWAY">Putaway</option>
                    <option value="MOVE">Move</option>
                    <option value="PICK">Pick</option>
                    <option value="DISPATCH">Dispatch</option>
                    <option value="DAMAGE">Damage</option>
                    <option value="ADJUSTMENT">Adjustment</option>
                    <option value="CONSUME">Consume</option>
                    <option value="PRODUCE">Produce</option>
                </select>
                <input type="text" placeholder="Search..." x-model="movementSearch" @input="filterMovements()">
            </div>
        </div>
        
        <div class="table-container">
            <table id="movement-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Type</th>
                        <th>Item</th>
                        <th>Lot</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Qty</th>
                        <th>User</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="mvt in filteredMovements" :key="mvt.ledger_id">
                        <tr>
                            <td x-text="formatDateTime(mvt.ts)"></td>
                            <td><span class="badge badge-primary" x-text="mvt.movement_type"></span></td>
                            <td x-text="mvt.item_name"></td>
                            <td><code x-text="mvt.barcode || '-'"></code></td>
                            <td x-text="mvt.from_location || '-'"></td>
                            <td x-text="mvt.to_location || '-'"></td>
                            <td :class="mvt.qty_delta > 0 ? 'text-success' : 'text-danger'"
                                x-text="(mvt.qty_delta > 0 ? '+' : '') + formatNumber(mvt.qty_delta) + ' ' + mvt.uom"></td>
                            <td x-text="mvt.user_name"></td>
                            <td x-text="mvt.reference_type + '#' + mvt.reference_id || '-'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php elseif ($section === 'expiry'): ?>
    <!-- Expiry Report -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon danger"><i class="ti ti-alert-circle"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="expiryStats.expired">0</div>
                <div class="stat-label">Already Expired</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="ti ti-clock"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="expiryStats.within7Days">0</div>
                <div class="stat-label">Expires in 7 Days</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon info"><i class="ti ti-calendar"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="expiryStats.within30Days">0</div>
                <div class="stat-label">Expires in 30 Days</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="ti ti-check"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="expiryStats.safe">0</div>
                <div class="stat-label">Safe (30+ Days)</div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Lots by Expiry Date</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Lot Barcode</th>
                        <th>Location</th>
                        <th>Qty On Hand</th>
                        <th>Expiry Date</th>
                        <th>Days Until Expiry</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="lot in expiringLots" :key="lot.lot_id">
                        <tr :class="{ 'text-danger': lot.days_until_expiry < 0, 'text-warning': lot.days_until_expiry <= 7 }">
                            <td x-text="lot.item_name"></td>
                            <td><code x-text="lot.barcode"></code></td>
                            <td x-text="lot.location_name"></td>
                            <td x-text="formatNumber(lot.qty_on_hand) + ' ' + lot.uom"></td>
                            <td x-text="lot.expiry_date"></td>
                            <td>
                                <span x-show="lot.days_until_expiry < 0" class="badge badge-danger">EXPIRED</span>
                                <span x-show="lot.days_until_expiry >= 0" x-text="lot.days_until_expiry + ' days'"></span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning" @click="flagForDisposal(lot)">
                                    <i class="ti ti-flag"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php elseif ($section === 'variance'): ?>
    <!-- Actual vs Ideal Report -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Production Variance Analysis</h3>
            <p class="card-subtitle">Compare actual ingredient usage vs recipe targets</p>
        </div>
        
        <div class="data-table-controls">
            <select x-model="varianceRecipeFilter" @change="loadVarianceData()">
                <option value="">All Recipes</option>
                <template x-for="recipe in recipes" :key="recipe.recipe_id">
                    <option :value="recipe.recipe_id" x-text="recipe.name"></option>
                </template>
            </select>
            <div class="d-flex gap-1">
                <input type="date" x-model="varianceDateFrom">
                <span style="align-self:center;">to</span>
                <input type="date" x-model="varianceDateTo">
                <button class="btn btn-primary" @click="loadVarianceData()">Apply</button>
            </div>
        </div>
        
        <div class="grid grid-2 mt-3">
            <div class="chart-container lg">
                <canvas id="varianceChart"></canvas>
            </div>
            <div>
                <h4>Summary Statistics</h4>
                <table style="margin-top:var(--space-md);">
                    <tr>
                        <th>Total Batches</th>
                        <td x-text="varianceStats.totalBatches">0</td>
                    </tr>
                    <tr>
                        <th>Avg Variance</th>
                        <td x-text="varianceStats.avgVariance + '%'">0%</td>
                    </tr>
                    <tr>
                        <th>Over-usage Incidents</th>
                        <td class="text-danger" x-text="varianceStats.overUsage">0</td>
                    </tr>
                    <tr>
                        <th>Under-usage Incidents</th>
                        <td class="text-success" x-text="varianceStats.underUsage">0</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <h4 class="mt-3">Detailed Variance by Batch</h4>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Batch ID</th>
                        <th>Recipe</th>
                        <th>Ingredient</th>
                        <th>Target</th>
                        <th>Actual</th>
                        <th>Variance</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="row in varianceData" :key="row.id">
                        <tr>
                            <td><code x-text="row.batch_id"></code></td>
                            <td x-text="row.recipe_name"></td>
                            <td x-text="row.ingredient_name"></td>
                            <td x-text="formatNumber(row.target_qty) + ' ' + row.uom"></td>
                            <td x-text="formatNumber(row.actual_qty) + ' ' + row.uom"></td>
                            <td :class="row.variance_pct > 0 ? 'text-danger' : 'text-success'"
                                x-text="(row.variance_pct > 0 ? '+' : '') + row.variance_pct.toFixed(2) + '%'"></td>
                            <td>
                                <span class="badge" 
                                      :class="Math.abs(row.variance_pct) <= 5 ? 'badge-success' : 'badge-warning'"
                                      x-text="Math.abs(row.variance_pct) <= 5 ? 'OK' : 'REVIEW'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php elseif ($section === 'consumption'): ?>
    <!-- Consumption Report -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Ingredient Consumption Analysis</h3>
        </div>
        
        <div class="grid grid-2">
            <div class="chart-container lg">
                <canvas id="consumptionTrendChart"></canvas>
            </div>
            <div class="chart-container lg">
                <canvas id="topConsumersChart"></canvas>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Consumption by Item</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>This Week</th>
                        <th>This Month</th>
                        <th>Avg Daily</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="item in consumptionData" :key="item.item_id">
                        <tr>
                            <td x-text="item.name"></td>
                            <td x-text="item.category"></td>
                            <td x-text="formatNumber(item.week_qty) + ' ' + item.uom"></td>
                            <td x-text="formatNumber(item.month_qty) + ' ' + item.uom"></td>
                            <td x-text="formatNumber(item.avg_daily) + ' ' + item.uom"></td>
                            <td>
                                <span :class="item.trend > 0 ? 'text-success' : 'text-danger'"
                                      x-text="(item.trend > 0 ? '↑' : '↓') + Math.abs(item.trend) + '%'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function reportsPage() {
    return {
        // Stock data
        stockData: [],
        filteredStock: [],
        stockSearch: '',
        locationFilter: '',
        categoryFilter: '',
        locations: [],
        categories: [],
        
        // Movement data
        movements: [],
        filteredMovements: [],
        movementSearch: '',
        movementTypeFilter: '',
        dateFrom: '',
        dateTo: '',
        
        // Expiry data
        expiringLots: [],
        expiryStats: { expired: 0, within7Days: 0, within30Days: 0, safe: 0 },
        
        // Variance data
        recipes: [],
        varianceData: [],
        varianceStats: { totalBatches: 0, avgVariance: 0, overUsage: 0, underUsage: 0 },
        varianceRecipeFilter: '',
        varianceDateFrom: '',
        varianceDateTo: '',
        
        // Consumption data
        consumptionData: [],
        
        async loadData() {
            // Set default dates
            const today = new Date();
            const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
            this.dateFrom = weekAgo.toISOString().split('T')[0];
            this.dateTo = today.toISOString().split('T')[0];
            this.varianceDateFrom = weekAgo.toISOString().split('T')[0];
            this.varianceDateTo = today.toISOString().split('T')[0];
            
            // Load common data
            this.locations = [
                { location_id: 1, name: 'Cold Storage' },
                { location_id: 2, name: 'Dry Storage' },
                { location_id: 3, name: 'Kitchen' },
                { location_id: 4, name: 'Dispatch' }
            ];
            
            this.categories = [
                { category_id: 1, name: 'Raw Materials' },
                { category_id: 2, name: 'Semi-Finished' },
                { category_id: 3, name: 'Finished Goods' }
            ];
            
            this.recipes = [
                { recipe_id: 1, name: 'White Bread Standard' },
                { recipe_id: 2, name: 'Classic Croissant' }
            ];
            
            // Load stock data
            this.stockData = [
                { id: 1, item_name: 'All Purpose Flour', item_sku: 'RM001', category_name: 'Raw Materials', location_name: 'Dry Storage', barcode: 'OF01202401100005', qc_status: 'PASS', expiry_date: '2024-03-15', qty_on_hand: 100, qty_reserved: 10, uom: 'kg' },
                { id: 2, item_name: 'Sugar', item_sku: 'RM002', category_name: 'Raw Materials', location_name: 'Dry Storage', barcode: 'OF02202401080003', qc_status: 'PASS', expiry_date: '2024-06-01', qty_on_hand: 50, qty_reserved: 5, uom: 'kg' },
                { id: 3, item_name: 'Butter', item_sku: 'RM003', category_name: 'Raw Materials', location_name: 'Cold Storage', barcode: 'OF03202312200012', qc_status: 'PASS', expiry_date: '2024-01-25', qty_on_hand: 20, qty_reserved: 0, uom: 'kg' },
                { id: 4, item_name: 'White Bread Loaf', item_sku: 'FG001', category_name: 'Finished Goods', location_name: 'Dispatch', barcode: 'OF05202401150001', qc_status: 'PASS', expiry_date: '2024-01-18', qty_on_hand: 150, qty_reserved: 50, uom: 'pcs' }
            ];
            this.filterStock();
            
            // Load movements
            this.movements = [
                { ledger_id: 1, ts: '2024-01-15 10:30:00', movement_type: 'PUTAWAY', item_name: 'All Purpose Flour', barcode: 'OF01202401150006', from_location: null, to_location: 'Dry Storage', qty_delta: 50, uom: 'kg', user_name: 'John', reference_type: 'GRN', reference_id: 101 },
                { ledger_id: 2, ts: '2024-01-15 11:00:00', movement_type: 'PICK', item_name: 'All Purpose Flour', barcode: 'OF01202401100005', from_location: 'Dry Storage', to_location: 'Kitchen', qty_delta: -10, uom: 'kg', user_name: 'Chef Mike', reference_type: 'PROD', reference_id: 201 },
                { ledger_id: 3, ts: '2024-01-15 14:00:00', movement_type: 'CONSUME', item_name: 'All Purpose Flour', barcode: 'OF01202401100005', from_location: 'Kitchen', to_location: null, qty_delta: -10, uom: 'kg', user_name: 'Chef Mike', reference_type: 'BATCH', reference_id: 301 },
                { ledger_id: 4, ts: '2024-01-15 16:30:00', movement_type: 'PRODUCE', item_name: 'White Bread Loaf', barcode: 'OF05202401150001', from_location: null, to_location: 'Dispatch', qty_delta: 50, uom: 'pcs', user_name: 'Chef Mike', reference_type: 'BATCH', reference_id: 301 }
            ];
            this.filterMovements();
            
            // Load expiry data
            this.expiringLots = [
                { lot_id: 1, item_name: 'Butter', barcode: 'OF03202312200012', location_name: 'Cold Storage', qty_on_hand: 20, uom: 'kg', expiry_date: '2024-01-25', days_until_expiry: 10 },
                { lot_id: 2, item_name: 'White Bread Loaf', barcode: 'OF05202401150001', location_name: 'Dispatch', qty_on_hand: 150, uom: 'pcs', expiry_date: '2024-01-18', days_until_expiry: 3 },
                { lot_id: 3, item_name: 'Cream', barcode: 'OF06202312150001', location_name: 'Cold Storage', qty_on_hand: 5, uom: 'l', expiry_date: '2024-01-14', days_until_expiry: -1 }
            ];
            this.expiryStats = { expired: 1, within7Days: 1, within30Days: 1, safe: 10 };
            
            // Load variance data
            this.varianceData = [
                { id: 1, batch_id: 'BATCH20240114003', recipe_name: 'White Bread Standard', ingredient_name: 'All Purpose Flour', target_qty: 10, actual_qty: 10.2, uom: 'kg', variance_pct: 2 },
                { id: 2, batch_id: 'BATCH20240114003', recipe_name: 'White Bread Standard', ingredient_name: 'Sugar', target_qty: 0.5, actual_qty: 0.48, uom: 'kg', variance_pct: -4 },
                { id: 3, batch_id: 'BATCH20240115001', recipe_name: 'White Bread Standard', ingredient_name: 'All Purpose Flour', target_qty: 10, actual_qty: 10.8, uom: 'kg', variance_pct: 8 }
            ];
            this.varianceStats = { totalBatches: 15, avgVariance: 2.5, overUsage: 3, underUsage: 2 };
            
            // Load consumption data
            this.consumptionData = [
                { item_id: 1, name: 'All Purpose Flour', category: 'Raw Materials', week_qty: 150, month_qty: 600, avg_daily: 20, uom: 'kg', trend: 5 },
                { item_id: 2, name: 'Sugar', category: 'Raw Materials', week_qty: 25, month_qty: 100, avg_daily: 3.5, uom: 'kg', trend: -2 },
                { item_id: 3, name: 'Butter', category: 'Raw Materials', week_qty: 15, month_qty: 60, avg_daily: 2, uom: 'kg', trend: 10 }
            ];
            
            this.initCharts();
        },
        
        filterStock() {
            let filtered = this.stockData;
            
            if (this.stockSearch) {
                const s = this.stockSearch.toLowerCase();
                filtered = filtered.filter(r => 
                    r.item_name.toLowerCase().includes(s) ||
                    r.barcode.toLowerCase().includes(s)
                );
            }
            
            if (this.locationFilter) {
                filtered = filtered.filter(r => r.location_id == this.locationFilter);
            }
            
            if (this.categoryFilter) {
                filtered = filtered.filter(r => r.category_id == this.categoryFilter);
            }
            
            this.filteredStock = filtered;
        },
        
        filterMovements() {
            let filtered = this.movements;
            
            if (this.movementSearch) {
                const s = this.movementSearch.toLowerCase();
                filtered = filtered.filter(m => 
                    m.item_name.toLowerCase().includes(s) ||
                    (m.barcode && m.barcode.toLowerCase().includes(s))
                );
            }
            
            if (this.movementTypeFilter) {
                filtered = filtered.filter(m => m.movement_type === this.movementTypeFilter);
            }
            
            this.filteredMovements = filtered;
        },
        
        isLowStock(row) {
            return (row.qty_on_hand - row.qty_reserved) < 10;
        },
        
        isExpiringSoon(row) {
            if (!row.expiry_date) return false;
            const expiry = new Date(row.expiry_date);
            const today = new Date();
            const diff = (expiry - today) / (1000 * 60 * 60 * 24);
            return diff <= 7;
        },
        
        getQcBadge(status) {
            const badges = { 'PASS': 'badge-success', 'FAIL': 'badge-danger', 'PENDING': 'badge-warning', 'HOLD': 'badge-info' };
            return badges[status] || 'badge-primary';
        },
        
        flagForDisposal(lot) {
            if (confirm(`Flag lot ${lot.barcode} for disposal?`)) {
                showToast('Lot flagged for disposal');
            }
        },
        
        loadVarianceData() {
            // Would reload data based on filters
            showToast('Variance data refreshed');
        },
        
        initCharts() {
            setTimeout(() => {
                // Stock by category
                const catChart = document.getElementById('stockByCategoryChart');
                if (catChart) {
                    new Chart(catChart, {
                        type: 'doughnut',
                        data: {
                            labels: ['Raw Materials', 'Semi-Finished', 'Finished Goods', 'Packaging'],
                            datasets: [{ data: [45, 20, 30, 5], backgroundColor: ['#4CAF50', '#FFA726', '#D84315', '#2196F3'] }]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
                    });
                }
                
                // Stock levels
                const levelChart = document.getElementById('stockLevelsChart');
                if (levelChart) {
                    new Chart(levelChart, {
                        type: 'bar',
                        data: {
                            labels: ['Flour', 'Sugar', 'Butter', 'Yeast', 'Salt'],
                            datasets: [
                                { label: 'On Hand', data: [100, 50, 20, 15, 25], backgroundColor: '#D84315' },
                                { label: 'Reserved', data: [10, 5, 0, 2, 3], backgroundColor: '#FFA726' }
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } } }
                    });
                }
                
                // Variance chart
                const varChart = document.getElementById('varianceChart');
                if (varChart) {
                    new Chart(varChart, {
                        type: 'bar',
                        data: {
                            labels: ['Flour', 'Sugar', 'Butter', 'Yeast', 'Salt'],
                            datasets: [{ label: 'Variance %', data: [2, -4, 8, 1, -2], backgroundColor: (ctx) => ctx.raw > 0 ? '#F44336' : '#4CAF50' }]
                        },
                        options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y' }
                    });
                }
                
                // Consumption trend
                const consChart = document.getElementById('consumptionTrendChart');
                if (consChart) {
                    new Chart(consChart, {
                        type: 'line',
                        data: {
                            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                            datasets: [
                                { label: 'Flour', data: [20, 22, 18, 25, 20, 15, 10], borderColor: '#D84315', tension: 0.4 },
                                { label: 'Sugar', data: [3, 4, 3.5, 4, 3, 2, 2], borderColor: '#FFA726', tension: 0.4 }
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } } }
                    });
                }
                
                // Top consumers
                const topChart = document.getElementById('topConsumersChart');
                if (topChart) {
                    new Chart(topChart, {
                        type: 'bar',
                        data: {
                            labels: ['Flour', 'Sugar', 'Butter', 'Yeast', 'Eggs'],
                            datasets: [{ label: 'Weekly Consumption', data: [150, 25, 15, 10, 8], backgroundColor: '#D84315' }]
                        },
                        options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y' }
                    });
                }
            }, 300);
        },
        
        formatNumber(num) {
            return new Intl.NumberFormat().format(num || 0);
        },
        
        formatDateTime(datetime) {
            if (!datetime) return '-';
            return new Date(datetime).toLocaleString();
        }
    };
}
</script>

