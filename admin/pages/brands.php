<?php
/**
 * Brands Management Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="brandsPage()" x-init="loadBrands()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <div>
            <p class="text-muted">Manage brand entities for your organization</p>
        </div>
        <button class="btn btn-primary" @click="showAddModal()">
            <i class="ti ti-plus"></i> Add Brand
        </button>
    </div>
    
    <!-- Filters & Search -->
    <div class="card">
        <div class="data-table-controls">
            <div class="data-table-search">
                <input type="text" placeholder="Search brands..." x-model="search" @input="filterBrands()">
            </div>
            <div class="data-table-filters">
                <select x-model="statusFilter" @change="filterBrands()">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="table-container">
            <table id="brands-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Brand Name</th>
                        <th>Code</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="brand in filteredBrands" :key="brand.id">
                        <tr>
                            <td x-text="brand.id"></td>
                            <td>
                                <strong x-text="brand.name"></strong>
                            </td>
                            <td><code x-text="brand.code"></code></td>
                            <td x-text="brand.item_count || 0"></td>
                            <td>
                                <span class="badge" 
                                      :class="brand.is_active ? 'badge-success' : 'badge-danger'"
                                      x-text="brand.is_active ? 'Active' : 'Inactive'"></span>
                            </td>
                            <td x-text="formatDate(brand.created_at)"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="editBrand(brand)">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" @click="deleteBrand(brand.id)">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredBrands.length === 0">
                        <td colspan="7" class="text-center text-muted">No brands found</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="pagination">
            <button :disabled="currentPage === 1" @click="currentPage--">&laquo; Prev</button>
            <template x-for="page in totalPages" :key="page">
                <button :class="{ 'active': page === currentPage }" @click="currentPage = page" x-text="page"></button>
            </template>
            <button :disabled="currentPage === totalPages" @click="currentPage++">Next &raquo;</button>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal">
            <div class="modal-header">
                <h3 x-text="editingBrand ? 'Edit Brand' : 'Add New Brand'"></h3>
                <button class="btn-icon" @click="showModal = false">
                    <i class="ti ti-x"></i>
                </button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveBrand()">
                    <div class="form-group">
                        <label for="brand-name">Brand Name *</label>
                        <input type="text" id="brand-name" x-model="form.name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="brand-code">Brand Code *</label>
                        <input type="text" id="brand-code" x-model="form.code" required 
                               maxlength="10" style="text-transform:uppercase;">
                        <p class="form-hint">Unique identifier (max 10 characters)</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="brand-description">Description</label>
                        <textarea id="brand-description" x-model="form.description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" x-model="form.is_active"> Active
                        </label>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <span x-text="editingBrand ? 'Update' : 'Create'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function brandsPage() {
    return {
        brands: [],
        filteredBrands: [],
        search: '',
        statusFilter: '',
        currentPage: 1,
        perPage: 10,
        totalPages: 1,
        showModal: false,
        editingBrand: null,
        form: {
            name: '',
            code: '',
            description: '',
            is_active: true
        },
        
        async loadBrands() {
            try {
                const response = await fetch('/api/brands/list.php');
                const data = await response.json();
                if (data.success) {
                    this.brands = data.data || [];
                    this.filterBrands();
                }
            } catch (error) {
                console.error('Failed to load brands:', error);
                // Demo data
                this.brands = [
                    { id: 1, name: 'OvenFresh', code: 'OF', item_count: 45, is_active: true, created_at: '2024-01-15' },
                    { id: 2, name: 'Artisan Bakes', code: 'AB', item_count: 23, is_active: true, created_at: '2024-02-10' },
                    { id: 3, name: 'Sweet Delights', code: 'SD', item_count: 18, is_active: false, created_at: '2024-03-05' }
                ];
                this.filterBrands();
            }
        },
        
        filterBrands() {
            let filtered = this.brands;
            
            if (this.search) {
                const s = this.search.toLowerCase();
                filtered = filtered.filter(b => 
                    b.name.toLowerCase().includes(s) || 
                    b.code.toLowerCase().includes(s)
                );
            }
            
            if (this.statusFilter) {
                const isActive = this.statusFilter === 'active';
                filtered = filtered.filter(b => b.is_active === isActive);
            }
            
            this.totalPages = Math.ceil(filtered.length / this.perPage) || 1;
            const start = (this.currentPage - 1) * this.perPage;
            this.filteredBrands = filtered.slice(start, start + this.perPage);
        },
        
        showAddModal() {
            this.editingBrand = null;
            this.form = { name: '', code: '', description: '', is_active: true };
            this.showModal = true;
        },
        
        editBrand(brand) {
            this.editingBrand = brand;
            this.form = { ...brand };
            this.showModal = true;
        },
        
        async saveBrand() {
            const endpoint = this.editingBrand 
                ? `/api/brands/update.php?id=${this.editingBrand.id}`
                : '/api/brands/create.php';
            
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                const data = await response.json();
                
                if (data.success) {
                    showToast(this.editingBrand ? 'Brand updated!' : 'Brand created!');
                    this.showModal = false;
                    this.loadBrands();
                } else {
                    showToast(data.error?.message || 'Failed to save', 'error');
                }
            } catch (error) {
                showToast('Failed to save brand', 'error');
            }
        },
        
        async deleteBrand(id) {
            if (!confirm('Are you sure you want to delete this brand?')) return;
            
            try {
                const response = await fetch(`/api/brands/delete.php?id=${id}`, {
                    method: 'DELETE'
                });
                const data = await response.json();
                
                if (data.success) {
                    showToast('Brand deleted!');
                    this.loadBrands();
                } else {
                    showToast(data.error?.message || 'Failed to delete', 'error');
                }
            } catch (error) {
                showToast('Failed to delete brand', 'error');
            }
        },
        
        formatDate(date) {
            if (!date) return '-';
            return new Date(date).toLocaleDateString();
        }
    };
}
</script>

