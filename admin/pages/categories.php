<?php
/**
 * Categories Management Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="categoriesPage()" x-init="loadCategories()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Organize items into categories</p>
        <button class="btn btn-primary" @click="showAddModal()">
            <i class="ti ti-plus"></i> Add Category
        </button>
    </div>
    
    <!-- Category Grid -->
    <div class="grid grid-4">
        <template x-for="category in categories" :key="category.category_id">
            <div class="card" style="margin-bottom:0;">
                <div class="d-flex align-center justify-between mb-2">
                    <div class="stat-icon" :style="'background:' + (category.color || '#eee') + '20; color:' + (category.color || '#666')">
                        <i :class="'ti ti-' + (category.icon || 'folder')"></i>
                    </div>
                    <div class="btn-group">
                        <button class="btn-icon" @click="editCategory(category)">
                            <i class="ti ti-edit"></i>
                        </button>
                        <button class="btn-icon" @click="deleteCategory(category.category_id)">
                            <i class="ti ti-trash"></i>
                        </button>
                    </div>
                </div>
                <h4 x-text="category.name" style="margin-bottom:4px;"></h4>
                <p class="text-muted" style="font-size:0.875rem;" x-text="(category.item_count || 0) + ' items'"></p>
            </div>
        </template>
        
        <!-- Empty State -->
        <div x-show="categories.length === 0" class="card" style="margin-bottom:0;">
            <div class="empty-state">
                <i class="ti ti-folder-off"></i>
                <h3>No Categories</h3>
                <p>Create your first category to organize items</p>
            </div>
        </div>
    </div>
    
    <!-- Full Table View -->
    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title">All Categories</h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary" onclick="exportToCSV('categories-table', 'categories.csv')">
                    <i class="ti ti-download"></i> Export
                </button>
            </div>
        </div>
        <div class="table-container">
            <table id="categories-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Parent</th>
                        <th>Items</th>
                        <th>Location Rules</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="category in categories" :key="category.category_id">
                        <tr>
                            <td x-text="category.category_id"></td>
                            <td>
                                <div class="d-flex align-center gap-1">
                                    <span class="status-dot" :style="'background:' + (category.color || '#ccc')"></span>
                                    <strong x-text="category.name"></strong>
                                </div>
                            </td>
                            <td x-text="category.parent_name || '-'"></td>
                            <td x-text="category.item_count || 0"></td>
                            <td x-text="category.rule_count || 0"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="editCategory(category)">Edit</button>
                                    <button class="btn btn-sm btn-secondary" @click="viewRules(category)">Rules</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal">
            <div class="modal-header">
                <h3 x-text="editingCategory ? 'Edit Category' : 'Add New Category'"></h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveCategory()">
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" x-model="form.name" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Parent Category</label>
                            <select x-model="form.parent_id">
                                <option value="">None (Top Level)</option>
                                <template x-for="cat in categories" :key="cat.category_id">
                                    <option :value="cat.category_id" x-text="cat.name"
                                            :disabled="editingCategory && cat.category_id === editingCategory.category_id"></option>
                                </template>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Color</label>
                            <input type="color" x-model="form.color" style="height:40px;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Icon (Tabler icon name)</label>
                        <input type="text" x-model="form.icon" placeholder="e.g., box, flour, cake">
                        <p class="form-hint">See <a href="https://tabler.io/icons" target="_blank">Tabler Icons</a></p>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea x-model="form.description" rows="2"></textarea>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" x-text="editingCategory ? 'Update' : 'Create'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function categoriesPage() {
    return {
        categories: [],
        showModal: false,
        editingCategory: null,
        form: {
            name: '',
            parent_id: '',
            color: '#D84315',
            icon: 'folder',
            description: ''
        },
        
        async loadCategories() {
            try {
                const response = await fetch('/api/categories/list.php');
                const data = await response.json();
                if (data.success) {
                    this.categories = data.data || [];
                }
            } catch (error) {
                // Demo data
                this.categories = [
                    { category_id: 1, name: 'Raw Materials', color: '#4CAF50', icon: 'plant', item_count: 25 },
                    { category_id: 2, name: 'Semi-Finished', color: '#FFA726', icon: 'clock', item_count: 15 },
                    { category_id: 3, name: 'Finished Goods', color: '#D84315', icon: 'package', item_count: 30 },
                    { category_id: 4, name: 'Packaging', color: '#2196F3', icon: 'box', item_count: 12 }
                ];
            }
        },
        
        showAddModal() {
            this.editingCategory = null;
            this.form = { name: '', parent_id: '', color: '#D84315', icon: 'folder', description: '' };
            this.showModal = true;
        },
        
        editCategory(category) {
            this.editingCategory = category;
            this.form = { ...category };
            this.showModal = true;
        },
        
        async saveCategory() {
            try {
                const endpoint = this.editingCategory 
                    ? `/api/categories/update.php?id=${this.editingCategory.category_id}`
                    : '/api/categories/create.php';
                
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast(this.editingCategory ? 'Category updated!' : 'Category created!');
                    this.showModal = false;
                    this.loadCategories();
                } else {
                    showToast(data.error?.message || 'Failed to save', 'error');
                }
            } catch (error) {
                showToast('Failed to save category', 'error');
            }
        },
        
        async deleteCategory(id) {
            if (!confirm('Are you sure? Items in this category will become uncategorized.')) return;
            
            try {
                const response = await fetch(`/api/categories/delete.php?id=${id}`, { method: 'DELETE' });
                const data = await response.json();
                if (data.success) {
                    showToast('Category deleted!');
                    this.loadCategories();
                }
            } catch (error) {
                showToast('Failed to delete category', 'error');
            }
        },
        
        viewRules(category) {
            window.location.href = `index.php?page=locations&rules_for=${category.category_id}`;
        }
    };
}
</script>

