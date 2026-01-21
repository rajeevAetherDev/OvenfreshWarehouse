<?php
/**
 * Audit Trail & Stock Audit Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="auditPage()" x-init="loadData()">
    <!-- Sub Navigation -->
    <div class="tabs" style="margin-bottom:var(--space-lg);">
        <div class="tab" :class="{ active: activeTab === 'ledger' }" @click="activeTab = 'ledger'">
            <i class="ti ti-book"></i> Inventory Ledger
        </div>
        <div class="tab" :class="{ active: activeTab === 'trace' }" @click="activeTab = 'trace'">
            <i class="ti ti-route"></i> Lot Traceability
        </div>
        <div class="tab" :class="{ active: activeTab === 'stocktake' }" @click="activeTab = 'stocktake'">
            <i class="ti ti-clipboard-check"></i> Stock Take
        </div>
        <div class="tab" :class="{ active: activeTab === 'adjustments' }" @click="activeTab = 'adjustments'">
            <i class="ti ti-adjustments"></i> Adjustments
        </div>
    </div>
    
    <!-- Inventory Ledger (Append-Only Audit Trail) -->
    <div class="card" x-show="activeTab === 'ledger'">
        <div class="card-header">
            <div>
                <h3 class="card-title">Inventory Ledger</h3>
                <p class="card-subtitle">Complete append-only audit trail of all inventory movements</p>
            </div>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary" onclick="exportToCSV('ledger-table', 'inventory-ledger.csv')">
                    <i class="ti ti-download"></i> Export
                </button>
            </div>
        </div>
        
        <div class="data-table-controls">
            <div class="d-flex gap-1">
                <input type="date" x-model="ledgerDateFrom">
                <span style="align-self:center;">to</span>
                <input type="date" x-model="ledgerDateTo">
            </div>
            <div class="d-flex gap-1">
                <select x-model="ledgerTypeFilter" @change="filterLedger()">
                    <option value="">All Movement Types</option>
                    <option value="PUTAWAY">Putaway</option>
                    <option value="MOVE">Move</option>
                    <option value="PICK">Pick</option>
                    <option value="DISPATCH">Dispatch</option>
                    <option value="DAMAGE">Damage</option>
                    <option value="ADJUSTMENT">Adjustment</option>
                    <option value="CONSUME">Consume</option>
                    <option value="PRODUCE">Produce</option>
                </select>
                <input type="text" placeholder="Search by lot, item, user..." x-model="ledgerSearch" @input="filterLedger()">
                <button class="btn btn-primary" @click="filterLedger()">
                    <i class="ti ti-search"></i> Search
                </button>
            </div>
        </div>
        
        <div class="table-container">
            <table id="ledger-table">
                <thead>
                    <tr>
                        <th>Ledger ID</th>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Movement Type</th>
                        <th>Item</th>
                        <th>Lot Barcode</th>
                        <th>From Location</th>
                        <th>To Location</th>
                        <th>Qty Delta</th>
                        <th>Reference</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="entry in filteredLedger" :key="entry.ledger_id">
                        <tr>
                            <td><code x-text="entry.ledger_id"></code></td>
                            <td x-text="formatDateTime(entry.ts)"></td>
                            <td x-text="entry.user_name"></td>
                            <td><span class="badge badge-primary" x-text="entry.movement_type"></span></td>
                            <td x-text="entry.item_name"></td>
                            <td><code x-text="entry.barcode || '-'"></code></td>
                            <td x-text="entry.from_location || '-'"></td>
                            <td x-text="entry.to_location || '-'"></td>
                            <td :class="entry.qty_delta > 0 ? 'text-success' : 'text-danger'"
                                x-text="(entry.qty_delta > 0 ? '+' : '') + formatNumber(entry.qty_delta, 4) + ' ' + entry.uom"></td>
                            <td>
                                <span x-show="entry.reference_type" x-text="entry.reference_type + ' #' + entry.reference_id"></span>
                                <span x-show="!entry.reference_type">-</span>
                            </td>
                            <td x-text="entry.remarks || '-'"></td>
                        </tr>
                    </template>
                    <tr x-show="filteredLedger.length === 0">
                        <td colspan="11" class="text-center text-muted">No ledger entries found</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="pagination">
            <button :disabled="ledgerPage === 1" @click="ledgerPage--; filterLedger()">&laquo;</button>
            <span class="text-muted" style="padding:0 16px;">Page <span x-text="ledgerPage"></span> of <span x-text="ledgerTotalPages"></span></span>
            <button :disabled="ledgerPage >= ledgerTotalPages" @click="ledgerPage++; filterLedger()">&raquo;</button>
        </div>
    </div>
    
    <!-- Lot Traceability -->
    <div class="card" x-show="activeTab === 'trace'">
        <div class="card-header">
            <div>
                <h3 class="card-title">Lot Traceability</h3>
                <p class="card-subtitle">Track lot from source to consumption/dispatch</p>
            </div>
        </div>
        
        <div class="form-group">
            <label>Enter Lot Barcode or ID</label>
            <div class="d-flex gap-1">
                <input type="text" x-model="traceLotBarcode" placeholder="Scan or enter lot barcode..." style="max-width:400px;">
                <button class="btn btn-primary" @click="traceLot()">
                    <i class="ti ti-search"></i> Trace
                </button>
            </div>
        </div>
        
        <!-- Trace Results -->
        <div x-show="traceResult" class="mt-3">
            <div class="grid grid-2" style="gap:var(--space-xl);">
                <!-- Lot Info -->
                <div>
                    <h4>Lot Information</h4>
                    <table style="margin-top:var(--space-md);">
                        <tr><th style="width:40%;">Barcode</th><td><code x-text="traceResult?.barcode"></code></td></tr>
                        <tr><th>Item</th><td x-text="traceResult?.item_name"></td></tr>
                        <tr><th>Source</th><td x-text="traceResult?.source_type"></td></tr>
                        <tr><th>Vendor Lot</th><td x-text="traceResult?.vendor_lot || '-'"></td></tr>
                        <tr><th>Mfg Date</th><td x-text="traceResult?.mfg_date || '-'"></td></tr>
                        <tr><th>Expiry Date</th><td x-text="traceResult?.expiry_date || '-'"></td></tr>
                        <tr><th>QC Status</th><td><span class="badge" :class="traceResult?.qc_status === 'PASS' ? 'badge-success' : 'badge-warning'" x-text="traceResult?.qc_status"></span></td></tr>
                        <tr><th>Status</th><td x-text="traceResult?.status"></td></tr>
                    </table>
                </div>
                
                <!-- Current Balance -->
                <div>
                    <h4>Current Balance</h4>
                    <table style="margin-top:var(--space-md);">
                        <thead>
                            <tr><th>Location</th><th>On Hand</th><th>Reserved</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="bal in traceResult?.balances || []" :key="bal.location_id">
                                <tr>
                                    <td x-text="bal.location_name"></td>
                                    <td x-text="formatNumber(bal.qty_on_hand) + ' ' + traceResult?.uom"></td>
                                    <td x-text="formatNumber(bal.qty_reserved) + ' ' + traceResult?.uom"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Movement History -->
            <h4 class="mt-3">Movement History</h4>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Movement</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Qty</th>
                            <th>User</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="mvt in traceResult?.movements || []" :key="mvt.ledger_id">
                            <tr>
                                <td x-text="formatDateTime(mvt.ts)"></td>
                                <td><span class="badge badge-primary" x-text="mvt.movement_type"></span></td>
                                <td x-text="mvt.from_location || '-'"></td>
                                <td x-text="mvt.to_location || '-'"></td>
                                <td :class="mvt.qty_delta > 0 ? 'text-success' : 'text-danger'"
                                    x-text="(mvt.qty_delta > 0 ? '+' : '') + formatNumber(mvt.qty_delta)"></td>
                                <td x-text="mvt.user_name"></td>
                                <td x-text="mvt.reference || '-'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            
            <!-- Downstream Usage (if consumed in production) -->
            <div x-show="traceResult?.downstream?.length > 0" class="mt-3">
                <h4>Downstream Usage (Production)</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Batch ID</th>
                            <th>Recipe</th>
                            <th>Output Item</th>
                            <th>Output Lot</th>
                            <th>Qty Used</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="ds in traceResult?.downstream || []" :key="ds.batch_id">
                            <tr>
                                <td><code x-text="ds.batch_id"></code></td>
                                <td x-text="ds.recipe_name"></td>
                                <td x-text="ds.output_item"></td>
                                <td><code x-text="ds.output_lot_barcode"></code></td>
                                <td x-text="formatNumber(ds.qty_used) + ' ' + ds.uom"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Stock Take -->
    <div class="card" x-show="activeTab === 'stocktake'">
        <div class="card-header">
            <div>
                <h3 class="card-title">Stock Take</h3>
                <p class="card-subtitle">Perform physical inventory counts and reconciliation</p>
            </div>
            <button class="btn btn-primary" @click="startStockTake()">
                <i class="ti ti-plus"></i> New Stock Take
            </button>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Stock Take ID</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Items Counted</th>
                        <th>Discrepancies</th>
                        <th>Performed By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="st in stockTakes" :key="st.id">
                        <tr>
                            <td><code x-text="'ST-' + st.id.toString().padStart(5, '0')"></code></td>
                            <td x-text="st.date"></td>
                            <td x-text="st.location_name"></td>
                            <td>
                                <span class="badge" :class="st.status === 'COMPLETED' ? 'badge-success' : 'badge-warning'"
                                      x-text="st.status"></span>
                            </td>
                            <td x-text="st.items_counted"></td>
                            <td :class="st.discrepancies > 0 ? 'text-danger' : ''" x-text="st.discrepancies"></td>
                            <td x-text="st.performed_by"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="viewStockTake(st)">View</button>
                                    <button class="btn btn-sm btn-primary" x-show="st.status === 'IN_PROGRESS'" @click="continueStockTake(st)">Continue</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="stockTakes.length === 0">
                        <td colspan="8" class="text-center text-muted">No stock takes recorded</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Manual Adjustments -->
    <div class="card" x-show="activeTab === 'adjustments'">
        <div class="card-header">
            <div>
                <h3 class="card-title">Inventory Adjustments</h3>
                <p class="card-subtitle">Record manual adjustments with reason codes</p>
            </div>
            <button class="btn btn-primary" @click="showAdjustmentModal()">
                <i class="ti ti-plus"></i> New Adjustment
            </button>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Adjustment Type</th>
                        <th>Item</th>
                        <th>Lot</th>
                        <th>Location</th>
                        <th>Qty Change</th>
                        <th>Reason</th>
                        <th>Approved By</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="adj in adjustments" :key="adj.id">
                        <tr>
                            <td x-text="adj.date"></td>
                            <td><span class="badge badge-warning" x-text="adj.type"></span></td>
                            <td x-text="adj.item_name"></td>
                            <td><code x-text="adj.barcode || '-'"></code></td>
                            <td x-text="adj.location_name"></td>
                            <td :class="adj.qty_delta > 0 ? 'text-success' : 'text-danger'"
                                x-text="(adj.qty_delta > 0 ? '+' : '') + formatNumber(adj.qty_delta) + ' ' + adj.uom"></td>
                            <td x-text="adj.reason"></td>
                            <td x-text="adj.approved_by || '-'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Adjustment Modal -->
    <div x-show="showAdjModal" class="modal-overlay" x-cloak @click.self="showAdjModal = false">
        <div class="modal">
            <div class="modal-header">
                <h3>Record Adjustment</h3>
                <button class="btn-icon" @click="showAdjModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="submitAdjustment()">
                    <div class="form-group">
                        <label>Adjustment Type *</label>
                        <select x-model="adjForm.type" required>
                            <option value="">Select type...</option>
                            <option value="COUNT_CORRECTION">Count Correction</option>
                            <option value="FOUND_STOCK">Found Stock</option>
                            <option value="LOST_STOCK">Lost/Missing Stock</option>
                            <option value="RECLASSIFICATION">Reclassification</option>
                            <option value="OTHER">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Lot Barcode *</label>
                        <input type="text" x-model="adjForm.barcode" required placeholder="Scan or enter barcode">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Location *</label>
                            <select x-model="adjForm.location_id" required>
                                <option value="">Select location...</option>
                                <template x-for="loc in locations" :key="loc.location_id">
                                    <option :value="loc.location_id" x-text="loc.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Quantity Change *</label>
                            <input type="number" x-model="adjForm.qty_delta" step="0.0001" required placeholder="+10 or -5">
                            <p class="form-hint">Positive to add, negative to remove</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Reason / Justification *</label>
                        <textarea x-model="adjForm.reason" rows="3" required placeholder="Explain the adjustment..."></textarea>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showAdjModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function auditPage() {
    return {
        activeTab: 'ledger',
        
        // Ledger
        ledgerEntries: [],
        filteredLedger: [],
        ledgerSearch: '',
        ledgerTypeFilter: '',
        ledgerDateFrom: '',
        ledgerDateTo: '',
        ledgerPage: 1,
        ledgerTotalPages: 1,
        
        // Trace
        traceLotBarcode: '',
        traceResult: null,
        
        // Stock Take
        stockTakes: [],
        
        // Adjustments
        adjustments: [],
        showAdjModal: false,
        locations: [],
        adjForm: {
            type: '',
            barcode: '',
            location_id: '',
            qty_delta: '',
            reason: ''
        },
        
        async loadData() {
            const today = new Date();
            const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
            this.ledgerDateFrom = weekAgo.toISOString().split('T')[0];
            this.ledgerDateTo = today.toISOString().split('T')[0];
            
            // Demo locations
            this.locations = [
                { location_id: 1, name: 'Cold Storage' },
                { location_id: 2, name: 'Dry Storage' },
                { location_id: 3, name: 'Kitchen' },
                { location_id: 4, name: 'Dispatch' }
            ];
            
            // Demo ledger entries
            this.ledgerEntries = [
                { ledger_id: 1001, ts: '2024-01-15 10:30:00', user_name: 'John', movement_type: 'PUTAWAY', item_name: 'All Purpose Flour', barcode: 'OF01202401150006', from_location: null, to_location: 'Dry Storage', qty_delta: 50, uom: 'kg', reference_type: 'GRN', reference_id: 101, remarks: 'Supplier delivery' },
                { ledger_id: 1002, ts: '2024-01-15 11:00:00', user_name: 'Chef Mike', movement_type: 'PICK', item_name: 'All Purpose Flour', barcode: 'OF01202401100005', from_location: 'Dry Storage', to_location: 'Kitchen', qty_delta: -10, uom: 'kg', reference_type: 'PROD', reference_id: 201, remarks: null },
                { ledger_id: 1003, ts: '2024-01-15 14:00:00', user_name: 'Chef Mike', movement_type: 'CONSUME', item_name: 'All Purpose Flour', barcode: 'OF01202401100005', from_location: 'Kitchen', to_location: null, qty_delta: -10, uom: 'kg', reference_type: 'BATCH', reference_id: 301, remarks: 'Bread production' },
                { ledger_id: 1004, ts: '2024-01-15 16:30:00', user_name: 'Chef Mike', movement_type: 'PRODUCE', item_name: 'White Bread Loaf', barcode: 'OF05202401150001', from_location: null, to_location: 'Dispatch', qty_delta: 50, uom: 'pcs', reference_type: 'BATCH', reference_id: 301, remarks: 'Batch output' },
                { ledger_id: 1005, ts: '2024-01-15 17:00:00', user_name: 'Admin', movement_type: 'ADJUSTMENT', item_name: 'Sugar', barcode: 'OF02202401080003', from_location: null, to_location: 'Dry Storage', qty_delta: 2, uom: 'kg', reference_type: 'STOCKTAKE', reference_id: 1, remarks: 'Count correction' }
            ];
            this.filterLedger();
            
            // Demo stock takes
            this.stockTakes = [
                { id: 1, date: '2024-01-15', location_name: 'Dry Storage', status: 'COMPLETED', items_counted: 25, discrepancies: 2, performed_by: 'Admin' },
                { id: 2, date: '2024-01-10', location_name: 'Cold Storage', status: 'COMPLETED', items_counted: 15, discrepancies: 0, performed_by: 'John' }
            ];
            
            // Demo adjustments
            this.adjustments = [
                { id: 1, date: '2024-01-15', type: 'COUNT_CORRECTION', item_name: 'Sugar', barcode: 'OF02202401080003', location_name: 'Dry Storage', qty_delta: 2, uom: 'kg', reason: 'Physical count higher than system', approved_by: 'Admin' },
                { id: 2, date: '2024-01-12', type: 'LOST_STOCK', item_name: 'Butter', barcode: 'OF03202312200012', location_name: 'Cold Storage', qty_delta: -0.5, uom: 'kg', reason: 'Unable to locate', approved_by: 'Manager' }
            ];
        },
        
        filterLedger() {
            let filtered = this.ledgerEntries;
            
            if (this.ledgerSearch) {
                const s = this.ledgerSearch.toLowerCase();
                filtered = filtered.filter(e => 
                    e.item_name.toLowerCase().includes(s) ||
                    (e.barcode && e.barcode.toLowerCase().includes(s)) ||
                    e.user_name.toLowerCase().includes(s)
                );
            }
            
            if (this.ledgerTypeFilter) {
                filtered = filtered.filter(e => e.movement_type === this.ledgerTypeFilter);
            }
            
            this.ledgerTotalPages = Math.ceil(filtered.length / 50) || 1;
            const start = (this.ledgerPage - 1) * 50;
            this.filteredLedger = filtered.slice(start, start + 50);
        },
        
        async traceLot() {
            if (!this.traceLotBarcode) {
                showToast('Please enter a lot barcode', 'error');
                return;
            }
            
            // Demo trace result
            this.traceResult = {
                lot_id: 123,
                barcode: this.traceLotBarcode || 'OF01202401100005',
                item_name: 'All Purpose Flour',
                source_type: 'PURCHASE',
                vendor_lot: 'VL-2024-001',
                mfg_date: '2024-01-10',
                expiry_date: '2024-03-15',
                qc_status: 'PASS',
                status: 'ACTIVE',
                uom: 'kg',
                balances: [
                    { location_id: 2, location_name: 'Dry Storage', qty_on_hand: 40, qty_reserved: 10 }
                ],
                movements: [
                    { ledger_id: 1001, ts: '2024-01-10 09:00:00', movement_type: 'PUTAWAY', from_location: null, to_location: 'Dry Storage', qty_delta: 100, user_name: 'John', reference: 'GRN #98' },
                    { ledger_id: 1002, ts: '2024-01-12 10:30:00', movement_type: 'PICK', from_location: 'Dry Storage', to_location: 'Kitchen', qty_delta: -30, user_name: 'Chef Mike', reference: 'PROD #201' },
                    { ledger_id: 1003, ts: '2024-01-12 14:00:00', movement_type: 'CONSUME', from_location: 'Kitchen', to_location: null, qty_delta: -30, user_name: 'Chef Mike', reference: 'BATCH #301' }
                ],
                downstream: [
                    { batch_id: 'BATCH20240112001', recipe_name: 'White Bread Standard', output_item: 'White Bread Loaf', output_lot_barcode: 'OF05202401120001', qty_used: 30, uom: 'kg' }
                ]
            };
            
            showToast('Lot traced successfully');
        },
        
        startStockTake() {
            showToast('Stock take wizard coming soon', 'info');
        },
        
        viewStockTake(st) {
            showToast(`Viewing stock take #${st.id}`, 'info');
        },
        
        continueStockTake(st) {
            showToast(`Continuing stock take #${st.id}`, 'info');
        },
        
        showAdjustmentModal() {
            this.adjForm = { type: '', barcode: '', location_id: '', qty_delta: '', reason: '' };
            this.showAdjModal = true;
        },
        
        async submitAdjustment() {
            try {
                const response = await fetch('/api/inventory/adjustment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.adjForm)
                });
                showToast('Adjustment recorded successfully');
                this.showAdjModal = false;
                this.loadData();
            } catch (error) {
                showToast('Adjustment recorded (demo mode)');
                this.showAdjModal = false;
            }
        },
        
        formatNumber(num, decimals = 2) {
            return new Intl.NumberFormat('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(num || 0);
        },
        
        formatDateTime(datetime) {
            if (!datetime) return '-';
            return new Date(datetime).toLocaleString();
        }
    };
}
</script>

