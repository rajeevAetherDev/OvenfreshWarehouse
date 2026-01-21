<?php
/**
 * Items (Catalogue) Management Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="itemsPage()" x-init="loadData()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Manage your product catalogue - raw materials, semi-finished, and finished goods</p>
        <div class="btn-group">
            <button class="btn btn-secondary" @click="importItems()">
                <i class="ti ti-upload"></i> Import
            </button>
            <button class="btn btn-secondary" onclick="exportToCSV('items-table', 'items.csv')">
                <i class="ti ti-download"></i> Export
            </button>
            <button class="btn btn-primary" @click="showAddModal()">
                <i class="ti ti-plus"></i> Add Item
            </button>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(5, 1fr);">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="ti ti-box"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.total">0</div>
                <div class="stat-label">Total Items</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="ti ti-plant"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.rm">0</div>
                <div class="stat-label">Raw Materials</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="ti ti-clock"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.sfg">0</div>
                <div class="stat-label">Semi-Finished</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon info"><i class="ti ti-package"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.fg">0</div>
                <div class="stat-label">Finished Goods</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="ti ti-box-seam"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.pack">0</div>
                <div class="stat-label">Packaging</div>
            </div>
        </div>
    </div>
    
    <!-- Filters & Table -->
    <div class="card">
        <div class="data-table-controls">
            <div class="data-table-search">
                <input type="text" placeholder="Search by name, SKU, barcode..." x-model="search" 
                       @input.debounce.300ms="filterItems()" style="width:300px;">
            </div>
            <div class="data-table-filters">
                <select x-model="filters.type" @change="filterItems()">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material</option>
                    <option value="SFG">Semi-Finished</option>
                    <option value="FG">Finished Good</option>
                    <option value="PACK">Packaging</option>
                </select>
                <select x-model="filters.category" @change="filterItems()">
                    <option value="">All Categories</option>
                    <template x-for="cat in categories" :key="cat.category_id">
                        <option :value="cat.category_id" x-text="cat.name"></option>
                    </template>
                </select>
                <select x-model="filters.status" @change="filterItems()">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
        
        <div class="table-container">
            <table id="items-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" @change="toggleAll($event)"></th>
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>UOM</th>
                        <th>Lot Policy</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="item in paginatedItems" :key="item.item_id">
                        <tr>
                            <td><input type="checkbox" :value="item.item_id" x-model="selected"></td>
                            <td><code x-text="item.sku || '-'"></code></td>
                            <td>
                                <strong x-text="item.name"></strong>
                                <br><small class="text-muted" x-text="item.description || ''"></small>
                            </td>
                            <td><span class="badge" :class="getTypeBadge(item.item_type)" x-text="item.item_type"></span></td>
                            <td x-text="item.category_name || '-'"></td>
                            <td x-text="item.uom_base"></td>
                            <td>
                                <span class="badge" :class="item.lot_policy === 'required' ? 'badge-danger' : 'badge-info'"
                                      x-text="item.lot_policy"></span>
                            </td>
                            <td x-text="formatNumber(item.total_stock || 0)"></td>
                            <td>
                                <span class="status-dot" :class="item.is_active ? 'active' : 'inactive'"></span>
                                <span x-text="item.is_active ? 'Active' : 'Inactive'"></span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="viewItem(item)">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-secondary" @click="editItem(item)">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-secondary" @click="viewLots(item)">
                                        <i class="ti ti-package"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredItems.length === 0">
                        <td colspan="10" class="text-center text-muted">No items found</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="d-flex justify-between align-center mt-2">
            <div class="text-muted">
                Showing <span x-text="((currentPage - 1) * perPage) + 1"></span> - 
                <span x-text="Math.min(currentPage * perPage, filteredItems.length)"></span> 
                of <span x-text="filteredItems.length"></span>
            </div>
            <div class="pagination">
                <button :disabled="currentPage === 1" @click="currentPage--">&laquo;</button>
                <template x-for="page in visiblePages" :key="page">
                    <button :class="{ 'active': page === currentPage }" 
                            @click="currentPage = page" x-text="page"></button>
                </template>
                <button :disabled="currentPage >= totalPages" @click="currentPage++">&raquo;</button>
            </div>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal lg">
            <div class="modal-header">
                <h3 x-text="editingItem ? 'Edit Item' : 'Add New Item'"></h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveItem()">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Item Name *</label>
                            <input type="text" x-model="form.name" required>
                        </div>
                        <div class="form-group">
                            <label>SKU</label>
                            <input type="text" x-model="form.sku" placeholder="Auto-generated if empty">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Item Type *</label>
                            <select x-model="form.item_type" required>
                                <option value="RM">Raw Material</option>
                                <option value="SFG">Semi-Finished</option>
                                <option value="FG">Finished Good</option>
                                <option value="PACK">Packaging</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select x-model="form.category_id">
                                <option value="">Select Category</option>
                                <template x-for="cat in categories" :key="cat.category_id">
                                    <option :value="cat.category_id" x-text="cat.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Base UOM *</label>
                            <select x-model="form.uom_base" required>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="g">Gram (g)</option>
                                <option value="l">Liter (l)</option>
                                <option value="ml">Milliliter (ml)</option>
                                <option value="pcs">Pieces (pcs)</option>
                                <option value="pack">Pack</option>
                                <option value="box">Box</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Lot Policy *</label>
                            <select x-model="form.lot_policy" required>
                                <option value="required">Required (Lot mandatory)</option>
                                <option value="optional">Optional</option>
                                <option value="none">None (No lot tracking)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea x-model="form.description" rows="2"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Reorder Point</label>
                            <input type="number" x-model="form.reorder_point" step="0.01" min="0">
                        </div>
                        <div class="form-group">
                            <label>Shelf Life (days)</label>
                            <input type="number" x-model="form.shelf_life_days" min="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="form.is_active"> Active</label>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" x-text="editingItem ? 'Update' : 'Create'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- View Item Detail Modal -->
    <div x-show="showDetailModal" class="modal-overlay" x-cloak @click.self="showDetailModal = false">
        <div class="modal lg">
            <div class="modal-header">
                <h3>Item Details</h3>
                <button class="btn-icon" @click="showDetailModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body" x-show="viewingItem">
                <div class="grid grid-2" style="gap:var(--space-lg);">
                    <div>
                        <h4 x-text="viewingItem?.name"></h4>
                        <p class="text-muted" x-text="viewingItem?.description"></p>
                        
                        <table style="margin-top:var(--space-md);">
                            <tr><th style="width:40%;">SKU</th><td x-text="viewingItem?.sku || '-'"></td></tr>
                            <tr><th>Type</th><td x-text="viewingItem?.item_type"></td></tr>
                            <tr><th>Category</th><td x-text="viewingItem?.category_name || '-'"></td></tr>
                            <tr><th>UOM</th><td x-text="viewingItem?.uom_base"></td></tr>
                            <tr><th>Lot Policy</th><td x-text="viewingItem?.lot_policy"></td></tr>
                            <tr><th>Shelf Life</th><td x-text="(viewingItem?.shelf_life_days || '-') + ' days'"></td></tr>
                        </table>
                    </div>
                    <div>
                        <h4>Stock Summary</h4>
                        <div class="stat-card" style="margin-top:var(--space-md);">
                            <div class="stat-content">
                                <div class="stat-value" x-text="formatNumber(viewingItem?.total_stock || 0)"></div>
                                <div class="stat-label">Total On Hand</div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <strong>Stock by Location:</strong>
                            <ul style="margin-top:var(--space-sm);padding-left:var(--space-lg);">
                                <template x-for="loc in viewingItem?.stock_by_location || []" :key="loc.location_id">
                                    <li x-text="loc.name + ': ' + formatNumber(loc.qty)"></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function itemsPage() {
    return {
        items: [],
        filteredItems: [],
        paginatedItems: [],
        categories: [],
        stats: { total: 0, rm: 0, sfg: 0, fg: 0, pack: 0 },
        search: '',
        filters: { type: '', category: '', status: '' },
        selected: [],
        currentPage: 1,
        perPage: 20,
        totalPages: 1,
        showModal: false,
        showDetailModal: false,
        editingItem: null,
        viewingItem: null,
        form: {
            name: '', sku: '', item_type: 'RM', category_id: '',
            uom_base: 'kg', lot_policy: 'required', description: '',
            reorder_point: 0, shelf_life_days: 30, is_active: true
        },
        
        get visiblePages() {
            const pages = [];
            const start = Math.max(1, this.currentPage - 2);
            const end = Math.min(this.totalPages, start + 4);
            for (let i = start; i <= end; i++) pages.push(i);
            return pages;
        },
        
        async loadData() {
            // Load categories
            try {
                const catResponse = await fetch('/api/categories/list.php');
                const catData = await catResponse.json();
                if (catData.success) this.categories = catData.data || [];
            } catch (e) {
                this.categories = [
                    { category_id: 1, name: 'Raw Materials' },
                    { category_id: 2, name: 'Semi-Finished' },
                    { category_id: 3, name: 'Finished Goods' },
                    { category_id: 4, name: 'Packaging' }
                ];
            }
            
            // Load items
            try {
                const response = await fetch('/api/items/list.php');
                const data = await response.json();
                if (data.success) this.items = data.data || [];
            } catch (e) {
                // Demo data
                this.items = [
                    { item_id: 1, name: 'All Purpose Flour', sku: 'RM001', item_type: 'RM', category_name: 'Raw Materials', uom_base: 'kg', lot_policy: 'required', is_active: true, total_stock: 500 },
                    { item_id: 2, name: 'Sugar', sku: 'RM002', item_type: 'RM', category_name: 'Raw Materials', uom_base: 'kg', lot_policy: 'required', is_active: true, total_stock: 200 },
                    { item_id: 3, name: 'Butter', sku: 'RM003', item_type: 'RM', category_name: 'Raw Materials', uom_base: 'kg', lot_policy: 'required', is_active: true, total_stock: 50 },
                    { item_id: 4, name: 'Bread Dough', sku: 'SFG001', item_type: 'SFG', category_name: 'Semi-Finished', uom_base: 'kg', lot_policy: 'required', is_active: true, total_stock: 100 },
                    { item_id: 5, name: 'White Bread Loaf', sku: 'FG001', item_type: 'FG', category_name: 'Finished Goods', uom_base: 'pcs', lot_policy: 'required', is_active: true, total_stock: 150 },
                    { item_id: 6, name: 'Croissant', sku: 'FG002', item_type: 'FG', category_name: 'Finished Goods', uom_base: 'pcs', lot_policy: 'required', is_active: true, total_stock: 80 },
                    { item_id: 7, name: 'Paper Bag Small', sku: 'PK001', item_type: 'PACK', category_name: 'Packaging', uom_base: 'pcs', lot_policy: 'none', is_active: true, total_stock: 1000 }
                ];
            }
            
            this.calculateStats();
            this.filterItems();
        },
        
        calculateStats() {
            this.stats.total = this.items.length;
            this.stats.rm = this.items.filter(i => i.item_type === 'RM').length;
            this.stats.sfg = this.items.filter(i => i.item_type === 'SFG').length;
            this.stats.fg = this.items.filter(i => i.item_type === 'FG').length;
            this.stats.pack = this.items.filter(i => i.item_type === 'PACK').length;
        },
        
        filterItems() {
            let filtered = this.items;
            
            if (this.search) {
                const s = this.search.toLowerCase();
                filtered = filtered.filter(i => 
                    i.name.toLowerCase().includes(s) || 
                    (i.sku && i.sku.toLowerCase().includes(s))
                );
            }
            
            if (this.filters.type) {
                filtered = filtered.filter(i => i.item_type === this.filters.type);
            }
            
            if (this.filters.category) {
                filtered = filtered.filter(i => i.category_id == this.filters.category);
            }
            
            if (this.filters.status) {
                const isActive = this.filters.status === 'active';
                filtered = filtered.filter(i => i.is_active === isActive);
            }
            
            this.filteredItems = filtered;
            this.totalPages = Math.ceil(filtered.length / this.perPage) || 1;
            this.currentPage = Math.min(this.currentPage, this.totalPages);
            this.paginate();
        },
        
        paginate() {
            const start = (this.currentPage - 1) * this.perPage;
            this.paginatedItems = this.filteredItems.slice(start, start + this.perPage);
        },
        
        getTypeBadge(type) {
            const badges = { 'RM': 'badge-success', 'SFG': 'badge-warning', 'FG': 'badge-info', 'PACK': 'badge-primary' };
            return badges[type] || 'badge-primary';
        },
        
        toggleAll(event) {
            this.selected = event.target.checked ? this.paginatedItems.map(i => i.item_id) : [];
        },
        
        showAddModal() {
            this.editingItem = null;
            this.form = {
                name: '', sku: '', item_type: 'RM', category_id: '',
                uom_base: 'kg', lot_policy: 'required', description: '',
                reorder_point: 0, shelf_life_days: 30, is_active: true
            };
            this.showModal = true;
        },
        
        editItem(item) {
            this.editingItem = item;
            this.form = { ...item };
            this.showModal = true;
        },
        
        viewItem(item) {
            this.viewingItem = item;
            this.showDetailModal = true;
        },
        
        viewLots(item) {
            window.location.href = `index.php?page=reports&section=lots&item_id=${item.item_id}`;
        },
        
        async saveItem() {
            try {
                const endpoint = this.editingItem 
                    ? `/api/items/update.php?id=${this.editingItem.item_id}`
                    : '/api/items/create.php';
                
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast(this.editingItem ? 'Item updated!' : 'Item created!');
                    this.showModal = false;
                    this.loadData();
                } else {
                    showToast(data.error?.message || 'Failed to save', 'error');
                }
            } catch (error) {
                showToast('Failed to save item', 'error');
            }
        },
        
        importItems() {
            showToast('Import functionality coming soon', 'info');
        },
        
        formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        }
    };
}
</script>

