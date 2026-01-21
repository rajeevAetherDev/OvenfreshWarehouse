<?php
/**
 * Damage Reporting Page
 * Handles wastage, spills, broken items, quality issues, etc.
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="damagePage()" x-init="loadData()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Record and track damage, wastage, spills, and quality issues</p>
        <button class="btn btn-primary" @click="showReportModal()">
            <i class="ti ti-alert-triangle"></i> Report Damage
        </button>
    </div>
    
    <!-- Stats by Type -->
    <div class="stats-grid" style="grid-template-columns: repeat(5, 1fr);">
        <div class="stat-card">
            <div class="stat-icon danger"><i class="ti ti-trash"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.wastage">0</div>
                <div class="stat-label">Wastage</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="ti ti-droplet"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.spill">0</div>
                <div class="stat-label">Spills</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="ti ti-hammer"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.broken">0</div>
                <div class="stat-label">Broken</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon info"><i class="ti ti-zoom-question"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.quality">0</div>
                <div class="stat-label">Quality Issues</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon primary"><i class="ti ti-clock"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.expired">0</div>
                <div class="stat-label">Expired</div>
            </div>
        </div>
    </div>
    
    <!-- Summary Charts -->
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Damage by Category</h3>
                <select class="btn btn-sm btn-secondary" x-model="chartPeriod" @change="updateCharts()">
                    <option value="week">This Week</option>
                    <option value="month">This Month</option>
                    <option value="quarter">This Quarter</option>
                </select>
            </div>
            <div class="chart-container">
                <canvas id="damageByCategory"></canvas>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Damage Trend</h3>
            </div>
            <div class="chart-container">
                <canvas id="damageTrend"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Damage Records Table -->
    <div class="card">
        <div class="data-table-controls">
            <div class="data-table-search">
                <input type="text" placeholder="Search..." x-model="search" @input="filterRecords()">
            </div>
            <div class="data-table-filters">
                <select x-model="typeFilter" @change="filterRecords()">
                    <option value="">All Types</option>
                    <option value="WASTAGE">Wastage</option>
                    <option value="SPILL">Spill</option>
                    <option value="BROKEN">Broken</option>
                    <option value="QUALITY">Quality Issue</option>
                    <option value="EXPIRED">Expired</option>
                    <option value="OTHER">Other</option>
                </select>
                <select x-model="dateFilter" @change="filterRecords()">
                    <option value="">All Time</option>
                    <option value="today">Today</option>
                    <option value="week">This Week</option>
                    <option value="month">This Month</option>
                </select>
                <button class="btn btn-secondary" onclick="exportToCSV('damage-table', 'damage-report.csv')">
                    <i class="ti ti-download"></i> Export
                </button>
            </div>
        </div>
        
        <div class="table-container">
            <table id="damage-table">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>Type</th>
                        <th>Item</th>
                        <th>Lot</th>
                        <th>Quantity</th>
                        <th>Location</th>
                        <th>Reported By</th>
                        <th>Reason</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="record in filteredRecords" :key="record.id">
                        <tr>
                            <td x-text="formatDateTime(record.reported_at)"></td>
                            <td>
                                <span class="badge" :class="getTypeBadge(record.damage_type)" x-text="record.damage_type"></span>
                            </td>
                            <td x-text="record.item_name"></td>
                            <td><code x-text="record.lot_barcode || '-'"></code></td>
                            <td class="text-danger" x-text="'-' + formatNumber(record.qty) + ' ' + record.uom"></td>
                            <td x-text="record.location_name"></td>
                            <td x-text="record.reported_by"></td>
                            <td x-text="record.reason || '-'"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="viewRecord(record)">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredRecords.length === 0">
                        <td colspan="9" class="text-center text-muted">No damage records found</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="pagination">
            <button :disabled="currentPage === 1" @click="currentPage--">&laquo;</button>
            <template x-for="page in totalPages" :key="page">
                <button :class="{ 'active': page === currentPage }" @click="currentPage = page" x-text="page"></button>
            </template>
            <button :disabled="currentPage >= totalPages" @click="currentPage++">&raquo;</button>
        </div>
    </div>
    
    <!-- Report Damage Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal lg">
            <div class="modal-header">
                <h3>Report Damage</h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="submitDamage()">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Damage Type *</label>
                            <select x-model="form.damage_type" required>
                                <option value="">Select type...</option>
                                <option value="WASTAGE">Wastage - Normal production loss</option>
                                <option value="SPILL">Spill - Accidental spillage</option>
                                <option value="BROKEN">Broken - Physical damage</option>
                                <option value="QUALITY">Quality Issue - Failed QC</option>
                                <option value="EXPIRED">Expired - Past expiry date</option>
                                <option value="OTHER">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Location *</label>
                            <select x-model="form.location_id" required>
                                <option value="">Select location...</option>
                                <template x-for="loc in locations" :key="loc.location_id">
                                    <option :value="loc.location_id" x-text="loc.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Scan or Select -->
                    <div class="form-group">
                        <label>Lot Barcode (scan or enter)</label>
                        <div class="d-flex gap-1">
                            <input type="text" x-model="form.barcode" placeholder="Scan barcode..." 
                                   @change="lookupBarcode()">
                            <button type="button" class="btn btn-secondary" @click="showItemSelector = !showItemSelector">
                                <i class="ti ti-list"></i> Browse
                            </button>
                        </div>
                    </div>
                    
                    <!-- Item Selector (if no barcode) -->
                    <div x-show="showItemSelector" class="form-group">
                        <label>Or Select Item</label>
                        <select x-model="form.item_id" @change="loadItemLots()">
                            <option value="">Select item...</option>
                            <template x-for="item in items" :key="item.item_id">
                                <option :value="item.item_id" x-text="item.name"></option>
                            </template>
                        </select>
                        
                        <div x-show="form.item_id" class="mt-1">
                            <label>Select Lot</label>
                            <select x-model="form.lot_id">
                                <option value="">Select lot...</option>
                                <template x-for="lot in itemLots" :key="lot.lot_id">
                                    <option :value="lot.lot_id" x-text="lot.barcode + ' (Qty: ' + lot.qty_on_hand + ')'"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Scanned Item Info -->
                    <div x-show="scannedItem" class="alert alert-info" style="margin:var(--space-md) 0;">
                        <div>
                            <strong x-text="scannedItem?.item_name"></strong>
                            <br>Lot: <code x-text="scannedItem?.barcode"></code>
                            <br>Available: <span x-text="scannedItem?.qty_available + ' ' + scannedItem?.uom"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Quantity Damaged *</label>
                            <input type="number" x-model="form.qty" step="0.0001" min="0.0001" required>
                        </div>
                        <div class="form-group">
                            <label>UOM</label>
                            <input type="text" x-model="form.uom" readonly :value="scannedItem?.uom || 'kg'">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Reason / Description *</label>
                        <textarea x-model="form.reason" rows="3" required 
                                  placeholder="Describe what happened..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Corrective Action Taken</label>
                        <textarea x-model="form.corrective_action" rows="2"
                                  placeholder="What was done to address the issue?"></textarea>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="ti ti-alert-triangle"></i> Submit Damage Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function damagePage() {
    return {
        records: [],
        filteredRecords: [],
        locations: [],
        items: [],
        itemLots: [],
        stats: { wastage: 0, spill: 0, broken: 0, quality: 0, expired: 0 },
        search: '',
        typeFilter: '',
        dateFilter: '',
        chartPeriod: 'week',
        currentPage: 1,
        perPage: 20,
        totalPages: 1,
        showModal: false,
        showItemSelector: false,
        scannedItem: null,
        form: {
            damage_type: '',
            location_id: '',
            barcode: '',
            item_id: '',
            lot_id: '',
            qty: '',
            uom: 'kg',
            reason: '',
            corrective_action: ''
        },
        
        async loadData() {
            // Load locations
            try {
                const locRes = await fetch('/api/locations/list.php');
                const locData = await locRes.json();
                if (locData.success) this.locations = locData.data || [];
            } catch (e) {
                this.locations = [
                    { location_id: 1, name: 'Cold Storage' },
                    { location_id: 2, name: 'Dry Storage' },
                    { location_id: 3, name: 'Kitchen' }
                ];
            }
            
            // Load items
            try {
                const itemRes = await fetch('/api/items/list.php');
                const itemData = await itemRes.json();
                if (itemData.success) this.items = itemData.data || [];
            } catch (e) {
                this.items = [
                    { item_id: 1, name: 'All Purpose Flour' },
                    { item_id: 2, name: 'Sugar' },
                    { item_id: 3, name: 'Butter' }
                ];
            }
            
            // Load damage records
            try {
                const response = await fetch('/api/damage/list.php');
                const data = await response.json();
                if (data.success) this.records = data.data || [];
            } catch (e) {
                // Demo data
                this.records = [
                    { id: 1, damage_type: 'SPILL', item_name: 'All Purpose Flour', lot_barcode: 'OF01202401100005', qty: 2.5, uom: 'kg', location_name: 'Kitchen', reported_by: 'John', reason: 'Bag tore during handling', reported_at: '2024-01-15 10:30:00' },
                    { id: 2, damage_type: 'EXPIRED', item_name: 'Butter', lot_barcode: 'OF03202312200012', qty: 5, uom: 'kg', location_name: 'Cold Storage', reported_by: 'Admin', reason: 'Past expiry date', reported_at: '2024-01-14 09:00:00' },
                    { id: 3, damage_type: 'QUALITY', item_name: 'Bread Dough', lot_barcode: 'OF04202401150001', qty: 10, uom: 'kg', location_name: 'Kitchen', reported_by: 'Chef Mike', reason: 'Failed consistency check', reported_at: '2024-01-14 14:00:00' },
                    { id: 4, damage_type: 'WASTAGE', item_name: 'Sugar', lot_barcode: 'OF02202401080003', qty: 0.5, uom: 'kg', location_name: 'Kitchen', reported_by: 'John', reason: 'Production trimming', reported_at: '2024-01-13 16:00:00' }
                ];
            }
            
            this.calculateStats();
            this.filterRecords();
            this.initCharts();
        },
        
        calculateStats() {
            this.stats.wastage = this.records.filter(r => r.damage_type === 'WASTAGE').length;
            this.stats.spill = this.records.filter(r => r.damage_type === 'SPILL').length;
            this.stats.broken = this.records.filter(r => r.damage_type === 'BROKEN').length;
            this.stats.quality = this.records.filter(r => r.damage_type === 'QUALITY').length;
            this.stats.expired = this.records.filter(r => r.damage_type === 'EXPIRED').length;
        },
        
        filterRecords() {
            let filtered = this.records;
            
            if (this.search) {
                const s = this.search.toLowerCase();
                filtered = filtered.filter(r => 
                    r.item_name.toLowerCase().includes(s) ||
                    (r.lot_barcode && r.lot_barcode.toLowerCase().includes(s))
                );
            }
            
            if (this.typeFilter) {
                filtered = filtered.filter(r => r.damage_type === this.typeFilter);
            }
            
            this.totalPages = Math.ceil(filtered.length / this.perPage) || 1;
            const start = (this.currentPage - 1) * this.perPage;
            this.filteredRecords = filtered.slice(start, start + this.perPage);
        },
        
        getTypeBadge(type) {
            const badges = {
                'WASTAGE': 'badge-danger',
                'SPILL': 'badge-warning',
                'BROKEN': 'badge-primary',
                'QUALITY': 'badge-info',
                'EXPIRED': 'badge-danger',
                'OTHER': 'badge-primary'
            };
            return badges[type] || 'badge-primary';
        },
        
        initCharts() {
            setTimeout(() => {
                // Category chart
                const catCanvas = document.getElementById('damageByCategory');
                if (catCanvas) {
                    new Chart(catCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: ['Wastage', 'Spill', 'Broken', 'Quality', 'Expired'],
                            datasets: [{
                                data: [this.stats.wastage, this.stats.spill, this.stats.broken, this.stats.quality, this.stats.expired],
                                backgroundColor: ['#F44336', '#FF9800', '#9E9E9E', '#2196F3', '#D84315']
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: true, position: 'right' } }
                        }
                    });
                }
                
                // Trend chart
                const trendCanvas = document.getElementById('damageTrend');
                if (trendCanvas) {
                    new Chart(trendCanvas, {
                        type: 'line',
                        data: {
                            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                            datasets: [{
                                label: 'Damage Incidents',
                                data: [2, 1, 3, 1, 2, 0, 1],
                                borderColor: '#F44336',
                                backgroundColor: 'rgba(244, 67, 54, 0.1)',
                                fill: true,
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } }
                        }
                    });
                }
            }, 300);
        },
        
        showReportModal() {
            this.form = {
                damage_type: '',
                location_id: '',
                barcode: '',
                item_id: '',
                lot_id: '',
                qty: '',
                uom: 'kg',
                reason: '',
                corrective_action: ''
            };
            this.scannedItem = null;
            this.showItemSelector = false;
            this.showModal = true;
        },
        
        async lookupBarcode() {
            if (!this.form.barcode) return;
            
            try {
                const response = await fetch(`/api/scan/barcode.php?barcode=${this.form.barcode}`);
                const data = await response.json();
                if (data.success) {
                    this.scannedItem = data.data;
                    this.form.lot_id = data.data.lot_id;
                    this.form.item_id = data.data.item_id;
                    this.form.uom = data.data.uom;
                    this.showItemSelector = false;
                } else {
                    showToast('Barcode not found', 'error');
                }
            } catch (e) {
                // Demo
                this.scannedItem = {
                    item_name: 'All Purpose Flour',
                    barcode: this.form.barcode,
                    qty_available: 50,
                    uom: 'kg',
                    lot_id: 123
                };
                this.form.uom = 'kg';
            }
        },
        
        async loadItemLots() {
            if (!this.form.item_id) {
                this.itemLots = [];
                return;
            }
            
            // Demo lots
            this.itemLots = [
                { lot_id: 1, barcode: 'OF01202401100001', qty_on_hand: 25 },
                { lot_id: 2, barcode: 'OF01202401120002', qty_on_hand: 30 }
            ];
        },
        
        async submitDamage() {
            try {
                const response = await fetch('/api/damage/report.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                const data = await response.json();
                if (data.success) {
                    showToast('Damage reported successfully!');
                    this.showModal = false;
                    this.loadData();
                } else {
                    showToast(data.error?.message || 'Failed to report damage', 'error');
                }
            } catch (error) {
                showToast('Damage reported (demo mode)');
                this.showModal = false;
            }
        },
        
        viewRecord(record) {
            // Show detail modal
            alert(`Damage Report #${record.id}\n\nType: ${record.damage_type}\nItem: ${record.item_name}\nQty: ${record.qty} ${record.uom}\nReason: ${record.reason}`);
        },
        
        formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        },
        
        formatDateTime(datetime) {
            if (!datetime) return '-';
            return new Date(datetime).toLocaleString();
        }
    };
}
</script>

