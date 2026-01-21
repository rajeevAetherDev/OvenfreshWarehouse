<?php
/**
 * Production Orders Management Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="productionPage()" x-init="loadData()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Manage production orders, track progress, and monitor batch outputs</p>
        <button class="btn btn-primary" @click="showCreateModal()">
            <i class="ti ti-plus"></i> Create Order
        </button>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon info"><i class="ti ti-clock"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.ready">0</div>
                <div class="stat-label">Ready to Start</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="ti ti-player-play"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.inProgress">0</div>
                <div class="stat-label">In Progress</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="ti ti-check"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.completed">0</div>
                <div class="stat-label">Completed Today</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon primary"><i class="ti ti-box"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="formatNumber(stats.outputQty)"></div>
                <div class="stat-label">Units Produced Today</div>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <div class="tabs">
        <div class="tab" :class="{ active: activeTab === 'orders' }" @click="activeTab = 'orders'">
            <i class="ti ti-list"></i> Orders
        </div>
        <div class="tab" :class="{ active: activeTab === 'timeline' }" @click="activeTab = 'timeline'">
            <i class="ti ti-timeline"></i> Timeline
        </div>
        <div class="tab" :class="{ active: activeTab === 'outputs' }" @click="activeTab = 'outputs'">
            <i class="ti ti-package"></i> Outputs
        </div>
    </div>
    
    <!-- Orders List -->
    <div class="card" x-show="activeTab === 'orders'">
        <div class="data-table-controls">
            <div class="data-table-search">
                <input type="text" placeholder="Search by batch ID, recipe..." x-model="search" @input="filterOrders()">
            </div>
            <div class="data-table-filters">
                <select x-model="statusFilter" @change="filterOrders()">
                    <option value="">All Status</option>
                    <option value="READY">Ready</option>
                    <option value="IN_PROGRESS">In Progress</option>
                    <option value="COMPLETED">Completed</option>
                    <option value="CANCELLED">Cancelled</option>
                </select>
                <select x-model="stationFilter" @change="filterOrders()">
                    <option value="">All Stations</option>
                    <template x-for="station in stations" :key="station.id">
                        <option :value="station.id" x-text="station.name"></option>
                    </template>
                </select>
            </div>
        </div>
        
        <div class="table-container">
            <table id="orders-table">
                <thead>
                    <tr>
                        <th>Batch ID</th>
                        <th>Recipe</th>
                        <th>Planned Qty</th>
                        <th>Station</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th>Started</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="order in filteredOrders" :key="order.order_id">
                        <tr>
                            <td><code x-text="order.batch_id"></code></td>
                            <td>
                                <strong x-text="order.recipe_name"></strong>
                                <br><small class="text-muted" x-text="order.output_item_name"></small>
                            </td>
                            <td x-text="formatNumber(order.planned_qty) + ' ' + (order.uom || 'pcs')"></td>
                            <td x-text="order.station_name || '-'"></td>
                            <td>
                                <span class="badge" :class="getStatusClass(order.status)" x-text="order.status"></span>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div style="flex:1;background:#eee;height:8px;border-radius:4px;overflow:hidden;">
                                        <div :style="'background:var(--primary);height:100%;width:' + (order.progress || 0) + '%'"></div>
                                    </div>
                                    <span class="text-muted" style="font-size:0.75rem;" x-text="(order.progress || 0) + '%'"></span>
                                </div>
                            </td>
                            <td x-text="order.started_at || '-'"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="viewOrder(order)">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-primary" @click="startOrder(order)" 
                                            x-show="order.status === 'READY'">
                                        <i class="ti ti-player-play"></i> Start
                                    </button>
                                    <button class="btn btn-sm btn-success" @click="completeOrder(order)"
                                            x-show="order.status === 'IN_PROGRESS'">
                                        <i class="ti ti-check"></i> Complete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredOrders.length === 0">
                        <td colspan="8" class="text-center text-muted">No production orders found</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Timeline View -->
    <div class="card" x-show="activeTab === 'timeline'">
        <div class="card-header">
            <h3 class="card-title">Production Timeline</h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary">Today</button>
                <button class="btn btn-sm btn-secondary">This Week</button>
            </div>
        </div>
        <div class="chart-container lg">
            <canvas id="productionTimeline"></canvas>
        </div>
    </div>
    
    <!-- Outputs -->
    <div class="card" x-show="activeTab === 'outputs'">
        <div class="card-header">
            <h3 class="card-title">Recent Batch Outputs</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Batch ID</th>
                        <th>Output Item</th>
                        <th>Lot Barcode</th>
                        <th>Qty Produced</th>
                        <th>Location</th>
                        <th>Completed At</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="output in outputs" :key="output.id">
                        <tr>
                            <td><code x-text="output.batch_id"></code></td>
                            <td x-text="output.item_name"></td>
                            <td><code x-text="output.lot_barcode"></code></td>
                            <td x-text="formatNumber(output.qty_produced) + ' ' + output.uom"></td>
                            <td x-text="output.location_name"></td>
                            <td x-text="output.completed_at"></td>
                        </tr>
                    </template>
                    <tr x-show="outputs.length === 0">
                        <td colspan="6" class="text-center text-muted">No outputs recorded yet</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Create Order Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal lg">
            <div class="modal-header">
                <h3>Create Production Order</h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="createOrder()">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Recipe *</label>
                            <select x-model="form.recipe_version_id" required @change="onRecipeChange()">
                                <option value="">Select recipe...</option>
                                <template x-for="recipe in recipes" :key="recipe.recipe_version_id">
                                    <option :value="recipe.recipe_version_id" 
                                            x-text="recipe.name + ' (v' + recipe.version_no + ')'"></option>
                                </template>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Planned Quantity *</label>
                            <input type="number" x-model="form.planned_qty" step="0.01" min="0.01" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Station</label>
                            <select x-model="form.station_id">
                                <option value="">Any Station</option>
                                <template x-for="station in stations" :key="station.id">
                                    <option :value="station.id" x-text="station.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Scheduled Date</label>
                            <input type="date" x-model="form.scheduled_date">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea x-model="form.notes" rows="2" placeholder="Special instructions..."></textarea>
                    </div>
                    
                    <!-- Ingredient Preview -->
                    <div x-show="selectedRecipe" style="border-top:1px solid var(--border);padding-top:var(--space-lg);margin-top:var(--space-lg);">
                        <h4 style="margin-bottom:var(--space-md);">Required Ingredients</h4>
                        <table>
                            <thead>
                                <tr>
                                    <th>Ingredient</th>
                                    <th>Qty Needed</th>
                                    <th>Available</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="ing in selectedRecipe?.ingredients || []" :key="ing.id">
                                    <tr>
                                        <td x-text="ing.item_name"></td>
                                        <td x-text="formatNumber(ing.target_qty * (form.planned_qty / selectedRecipe.standard_batch_qty)) + ' ' + ing.uom"></td>
                                        <td x-text="formatNumber(ing.available_qty || 0) + ' ' + ing.uom"></td>
                                        <td>
                                            <span class="badge" :class="(ing.available_qty || 0) >= (ing.target_qty * (form.planned_qty / selectedRecipe.standard_batch_qty)) ? 'badge-success' : 'badge-danger'"
                                                  x-text="(ing.available_qty || 0) >= (ing.target_qty * (form.planned_qty / selectedRecipe.standard_batch_qty)) ? 'OK' : 'LOW'"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Order Detail Modal -->
    <div x-show="showDetailModal" class="modal-overlay" x-cloak @click.self="showDetailModal = false">
        <div class="modal xl">
            <div class="modal-header">
                <h3>Order Details: <code x-text="selectedOrder?.batch_id"></code></h3>
                <button class="btn-icon" @click="showDetailModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body" x-show="selectedOrder">
                <div class="grid grid-2" style="gap:var(--space-xl);">
                    <div>
                        <h4>Order Information</h4>
                        <table>
                            <tr><th style="width:40%;">Recipe</th><td x-text="selectedOrder?.recipe_name"></td></tr>
                            <tr><th>Output Item</th><td x-text="selectedOrder?.output_item_name"></td></tr>
                            <tr><th>Planned Qty</th><td x-text="formatNumber(selectedOrder?.planned_qty) + ' ' + (selectedOrder?.uom || 'pcs')"></td></tr>
                            <tr><th>Station</th><td x-text="selectedOrder?.station_name || 'Not assigned'"></td></tr>
                            <tr><th>Status</th><td><span class="badge" :class="getStatusClass(selectedOrder?.status)" x-text="selectedOrder?.status"></span></td></tr>
                            <tr><th>Created</th><td x-text="selectedOrder?.created_at"></td></tr>
                        </table>
                    </div>
                    <div>
                        <h4>Ingredient Consumption</h4>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Ingredient</th>
                                        <th>Target</th>
                                        <th>Actual</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="cons in selectedOrder?.consumption || []" :key="cons.id">
                                        <tr>
                                            <td x-text="cons.item_name"></td>
                                            <td x-text="formatNumber(cons.target_qty) + ' ' + cons.uom"></td>
                                            <td x-text="formatNumber(cons.actual_qty) + ' ' + cons.uom"></td>
                                            <td>
                                                <span class="badge" :class="cons.result === 'PASS' ? 'badge-success' : 'badge-warning'"
                                                      x-text="cons.result"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function productionPage() {
    return {
        orders: [],
        filteredOrders: [],
        outputs: [],
        recipes: [],
        stations: [],
        stats: { ready: 0, inProgress: 0, completed: 0, outputQty: 0 },
        activeTab: 'orders',
        search: '',
        statusFilter: '',
        stationFilter: '',
        showModal: false,
        showDetailModal: false,
        selectedOrder: null,
        selectedRecipe: null,
        form: {
            recipe_version_id: '',
            planned_qty: 100,
            station_id: '',
            scheduled_date: new Date().toISOString().split('T')[0],
            notes: ''
        },
        
        async loadData() {
            // Load recipes
            try {
                const recipeRes = await fetch('/api/recipes/list.php');
                const recipeData = await recipeRes.json();
                if (recipeData.success) this.recipes = recipeData.data || [];
            } catch (e) {
                this.recipes = [
                    { recipe_version_id: 1, name: 'White Bread Standard', version_no: 1, standard_batch_qty: 50 },
                    { recipe_version_id: 2, name: 'Classic Croissant', version_no: 2, standard_batch_qty: 24 }
                ];
            }
            
            // Demo stations
            this.stations = [
                { id: 1, name: 'Mixing Station 1' },
                { id: 2, name: 'Baking Oven A' },
                { id: 3, name: 'Baking Oven B' }
            ];
            
            // Load orders
            try {
                const response = await fetch('/api/production/orders.php');
                const data = await response.json();
                if (data.success) this.orders = data.data || [];
            } catch (e) {
                this.orders = [
                    { order_id: 1, batch_id: 'BATCH20240115001', recipe_name: 'White Bread Standard', output_item_name: 'White Bread Loaf', planned_qty: 100, uom: 'pcs', station_name: 'Baking Oven A', status: 'IN_PROGRESS', progress: 60, started_at: '10:30 AM' },
                    { order_id: 2, batch_id: 'BATCH20240115002', recipe_name: 'Classic Croissant', output_item_name: 'Croissant', planned_qty: 48, uom: 'pcs', station_name: 'Mixing Station 1', status: 'READY', progress: 0 },
                    { order_id: 3, batch_id: 'BATCH20240114003', recipe_name: 'White Bread Standard', output_item_name: 'White Bread Loaf', planned_qty: 150, uom: 'pcs', station_name: 'Baking Oven B', status: 'COMPLETED', progress: 100, started_at: 'Yesterday' }
                ];
            }
            
            // Demo outputs
            this.outputs = [
                { id: 1, batch_id: 'BATCH20240114003', item_name: 'White Bread Loaf', lot_barcode: 'OF05202401150001', qty_produced: 148, uom: 'pcs', location_name: 'Dispatch Area', completed_at: 'Jan 14, 4:30 PM' }
            ];
            
            this.calculateStats();
            this.filterOrders();
        },
        
        calculateStats() {
            this.stats.ready = this.orders.filter(o => o.status === 'READY').length;
            this.stats.inProgress = this.orders.filter(o => o.status === 'IN_PROGRESS').length;
            this.stats.completed = this.orders.filter(o => o.status === 'COMPLETED').length;
            this.stats.outputQty = this.outputs.reduce((sum, o) => sum + (o.qty_produced || 0), 0);
        },
        
        filterOrders() {
            let filtered = this.orders;
            
            if (this.search) {
                const s = this.search.toLowerCase();
                filtered = filtered.filter(o => 
                    o.batch_id.toLowerCase().includes(s) ||
                    o.recipe_name.toLowerCase().includes(s)
                );
            }
            
            if (this.statusFilter) {
                filtered = filtered.filter(o => o.status === this.statusFilter);
            }
            
            if (this.stationFilter) {
                filtered = filtered.filter(o => o.station_id == this.stationFilter);
            }
            
            this.filteredOrders = filtered;
        },
        
        getStatusClass(status) {
            const classes = {
                'READY': 'badge-info',
                'IN_PROGRESS': 'badge-warning',
                'COMPLETED': 'badge-success',
                'CANCELLED': 'badge-danger'
            };
            return classes[status] || 'badge-primary';
        },
        
        showCreateModal() {
            this.form = {
                recipe_version_id: '',
                planned_qty: 100,
                station_id: '',
                scheduled_date: new Date().toISOString().split('T')[0],
                notes: ''
            };
            this.selectedRecipe = null;
            this.showModal = true;
        },
        
        onRecipeChange() {
            this.selectedRecipe = this.recipes.find(r => r.recipe_version_id == this.form.recipe_version_id) || null;
        },
        
        async createOrder() {
            try {
                const response = await fetch('/api/production/create.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                const data = await response.json();
                if (data.success) {
                    showToast('Production order created!');
                    this.showModal = false;
                    this.loadData();
                } else {
                    showToast(data.error?.message || 'Failed to create order', 'error');
                }
            } catch (error) {
                showToast('Failed to create order', 'error');
            }
        },
        
        viewOrder(order) {
            this.selectedOrder = order;
            this.showDetailModal = true;
        },
        
        async startOrder(order) {
            if (!confirm(`Start production for batch ${order.batch_id}?`)) return;
            showToast('Production started!');
            order.status = 'IN_PROGRESS';
            order.progress = 10;
        },
        
        async completeOrder(order) {
            if (!confirm(`Mark batch ${order.batch_id} as completed?`)) return;
            showToast('Production completed!');
            order.status = 'COMPLETED';
            order.progress = 100;
            this.calculateStats();
        },
        
        formatNumber(num) {
            return new Intl.NumberFormat().format(num || 0);
        }
    };
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize timeline chart if visible
    const timelineCanvas = document.getElementById('productionTimeline');
    if (timelineCanvas) {
        setTimeout(() => {
            new Chart(timelineCanvas, {
                type: 'bar',
                data: {
                    labels: ['6AM', '8AM', '10AM', '12PM', '2PM', '4PM', '6PM'],
                    datasets: [
                        { label: 'Bread', data: [2, 5, 4, 3, 6, 4, 2], backgroundColor: '#D84315' },
                        { label: 'Pastry', data: [1, 3, 2, 4, 2, 3, 1], backgroundColor: '#FFA726' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true, position: 'top' } },
                    scales: {
                        x: { stacked: true },
                        y: { stacked: true, beginAtZero: true }
                    }
                }
            });
        }, 500);
    }
});
</script>

