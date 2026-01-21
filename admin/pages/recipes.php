<?php
/**
 * Recipes Management Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="recipesPage()" x-init="loadData()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Create and manage production recipes with ingredients and tolerances</p>
        <button class="btn btn-primary" @click="showAddModal()">
            <i class="ti ti-plus"></i> New Recipe
        </button>
    </div>
    
    <!-- Recipe Cards Grid -->
    <div class="grid grid-3">
        <template x-for="recipe in recipes" :key="recipe.recipe_id">
            <div class="card" style="margin-bottom:0;cursor:pointer;" @click="viewRecipe(recipe)">
                <div class="d-flex justify-between align-center mb-2">
                    <span class="badge badge-primary" x-text="recipe.category || 'General'"></span>
                    <span class="badge" :class="recipe.is_active ? 'badge-success' : 'badge-danger'"
                          x-text="recipe.is_active ? 'Active' : 'Draft'"></span>
                </div>
                <h4 x-text="recipe.name" style="margin-bottom:4px;"></h4>
                <p class="text-muted" style="font-size:0.875rem;" x-text="'Output: ' + (recipe.output_item_name || 'Not set')"></p>
                
                <div class="d-flex justify-between align-center mt-2" style="padding-top:12px;border-top:1px solid var(--border);">
                    <span class="text-muted" style="font-size:0.75rem;">
                        <i class="ti ti-list-numbers"></i> 
                        <span x-text="(recipe.ingredient_count || 0) + ' ingredients'"></span>
                    </span>
                    <span class="text-muted" style="font-size:0.75rem;">
                        <i class="ti ti-versions"></i> 
                        <span x-text="'v' + (recipe.active_version || 1)"></span>
                    </span>
                </div>
            </div>
        </template>
        
        <!-- Empty State -->
        <div x-show="recipes.length === 0" class="card" style="margin-bottom:0;grid-column:1/-1;">
            <div class="empty-state">
                <i class="ti ti-chef-hat"></i>
                <h3>No Recipes Yet</h3>
                <p>Create your first recipe to start managing production formulas</p>
                <button class="btn btn-primary mt-2" @click="showAddModal()">
                    <i class="ti ti-plus"></i> Create Recipe
                </button>
            </div>
        </div>
    </div>
    
    <!-- Recipe Detail Modal -->
    <div x-show="showDetailModal" class="modal-overlay" x-cloak @click.self="showDetailModal = false">
        <div class="modal xl">
            <div class="modal-header">
                <h3 x-text="selectedRecipe?.name || 'Recipe Details'"></h3>
                <div class="btn-group">
                    <button class="btn btn-secondary" @click="editRecipe(selectedRecipe)">
                        <i class="ti ti-edit"></i> Edit
                    </button>
                    <button class="btn btn-primary" @click="createVersion(selectedRecipe)">
                        <i class="ti ti-copy"></i> New Version
                    </button>
                    <button class="btn-icon" @click="showDetailModal = false"><i class="ti ti-x"></i></button>
                </div>
            </div>
            <div class="modal-body" x-show="selectedRecipe">
                <div class="grid grid-2" style="gap:var(--space-xl);">
                    <!-- Left: Recipe Info -->
                    <div>
                        <h4 style="margin-bottom:var(--space-md);">Recipe Information</h4>
                        <table>
                            <tr><th style="width:40%;">Output Item</th><td x-text="selectedRecipe?.output_item_name"></td></tr>
                            <tr><th>Standard Batch</th><td x-text="selectedRecipe?.standard_batch_qty + ' ' + selectedRecipe?.output_uom"></td></tr>
                            <tr><th>Active Version</th><td x-text="'v' + (selectedRecipe?.active_version || 1)"></td></tr>
                            <tr><th>Effective From</th><td x-text="selectedRecipe?.effective_from || '-'"></td></tr>
                            <tr><th>Total Cost</th><td x-text="'$' + formatNumber(selectedRecipe?.estimated_cost || 0)"></td></tr>
                        </table>
                        
                        <h4 style="margin:var(--space-lg) 0 var(--space-md);">Production Notes</h4>
                        <p class="text-muted" x-text="selectedRecipe?.notes || 'No notes added.'"></p>
                    </div>
                    
                    <!-- Right: Ingredients -->
                    <div>
                        <h4 style="margin-bottom:var(--space-md);">Ingredients</h4>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Ingredient</th>
                                        <th>Target Qty</th>
                                        <th>Tolerance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(ing, idx) in selectedRecipe?.ingredients || []" :key="ing.id">
                                        <tr>
                                            <td x-text="idx + 1"></td>
                                            <td>
                                                <strong x-text="ing.item_name"></strong>
                                                <br><small class="text-muted" x-text="ing.item_sku || ''"></small>
                                            </td>
                                            <td x-text="formatNumber(ing.target_qty) + ' ' + ing.uom"></td>
                                            <td>
                                                <span class="text-muted">
                                                    ±<span x-text="(ing.tolerance_min * 100).toFixed(1) + '%'"></span>
                                                </span>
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
    
    <!-- Add/Edit Recipe Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal xl">
            <div class="modal-header">
                <h3 x-text="editingRecipe ? 'Edit Recipe' : 'Create New Recipe'"></h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveRecipe()">
                    <!-- Basic Info -->
                    <div class="form-row">
                        <div class="form-group">
                            <label>Recipe Name *</label>
                            <input type="text" x-model="form.name" required placeholder="e.g., White Bread Standard">
                        </div>
                        <div class="form-group">
                            <label>Output Item *</label>
                            <select x-model="form.output_item_id" required>
                                <option value="">Select finished product...</option>
                                <template x-for="item in outputItems" :key="item.item_id">
                                    <option :value="item.item_id" x-text="item.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Standard Batch Size</label>
                            <input type="number" x-model="form.standard_batch_qty" step="0.01" min="0.01">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select x-model="form.category">
                                <option value="">General</option>
                                <option value="Bread">Bread</option>
                                <option value="Pastry">Pastry</option>
                                <option value="Cake">Cake</option>
                                <option value="Cookie">Cookie</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Ingredients Section -->
                    <h4 style="margin:var(--space-lg) 0 var(--space-md);border-top:1px solid var(--border);padding-top:var(--space-lg);">
                        Ingredients
                    </h4>
                    
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Sequence</th>
                                    <th>Ingredient *</th>
                                    <th>Target Qty *</th>
                                    <th>UOM</th>
                                    <th>Min Tol %</th>
                                    <th>Max Tol %</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(ing, idx) in form.ingredients" :key="idx">
                                    <tr>
                                        <td>
                                            <input type="number" x-model="ing.sequence_no" min="1" style="width:60px;">
                                        </td>
                                        <td>
                                            <select x-model="ing.ingredient_item_id" required style="min-width:200px;">
                                                <option value="">Select...</option>
                                                <template x-for="item in ingredientItems" :key="item.item_id">
                                                    <option :value="item.item_id" x-text="item.name + ' (' + item.sku + ')'"></option>
                                                </template>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" x-model="ing.target_qty" step="0.0001" min="0.0001" 
                                                   required style="width:100px;">
                                        </td>
                                        <td>
                                            <select x-model="ing.uom" style="width:80px;">
                                                <option value="kg">kg</option>
                                                <option value="g">g</option>
                                                <option value="l">l</option>
                                                <option value="ml">ml</option>
                                                <option value="pcs">pcs</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" x-model="ing.tolerance_min" step="0.01" min="0" max="100"
                                                   style="width:70px;" placeholder="5">
                                        </td>
                                        <td>
                                            <input type="number" x-model="ing.tolerance_max" step="0.01" min="0" max="100"
                                                   style="width:70px;" placeholder="5">
                                        </td>
                                        <td>
                                            <button type="button" class="btn-icon" @click="removeIngredient(idx)">
                                                <i class="ti ti-trash text-danger"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    
                    <button type="button" class="btn btn-secondary mt-2" @click="addIngredient()">
                        <i class="ti ti-plus"></i> Add Ingredient
                    </button>
                    
                    <div class="form-group mt-3">
                        <label>Production Notes</label>
                        <textarea x-model="form.notes" rows="3" placeholder="Special instructions, techniques, etc."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="form.is_active"> Active (ready for production)</label>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" x-text="editingRecipe ? 'Update Recipe' : 'Create Recipe'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function recipesPage() {
    return {
        recipes: [],
        outputItems: [],
        ingredientItems: [],
        showModal: false,
        showDetailModal: false,
        editingRecipe: null,
        selectedRecipe: null,
        form: {
            name: '',
            output_item_id: '',
            standard_batch_qty: 100,
            category: '',
            notes: '',
            is_active: true,
            ingredients: []
        },
        
        async loadData() {
            // Load items for dropdowns
            try {
                const response = await fetch('/api/items/list.php');
                const data = await response.json();
                if (data.success) {
                    const items = data.data || [];
                    this.outputItems = items.filter(i => i.item_type === 'FG' || i.item_type === 'SFG');
                    this.ingredientItems = items.filter(i => i.item_type === 'RM' || i.item_type === 'SFG');
                }
            } catch (e) {
                this.outputItems = [
                    { item_id: 5, name: 'White Bread Loaf', sku: 'FG001' },
                    { item_id: 6, name: 'Croissant', sku: 'FG002' }
                ];
                this.ingredientItems = [
                    { item_id: 1, name: 'All Purpose Flour', sku: 'RM001' },
                    { item_id: 2, name: 'Sugar', sku: 'RM002' },
                    { item_id: 3, name: 'Butter', sku: 'RM003' },
                    { item_id: 8, name: 'Yeast', sku: 'RM004' },
                    { item_id: 9, name: 'Salt', sku: 'RM005' }
                ];
            }
            
            // Load recipes
            try {
                const response = await fetch('/api/recipes/list.php');
                const data = await response.json();
                if (data.success) this.recipes = data.data || [];
            } catch (e) {
                // Demo recipes
                this.recipes = [
                    {
                        recipe_id: 1,
                        name: 'White Bread Standard',
                        output_item_name: 'White Bread Loaf',
                        output_uom: 'pcs',
                        standard_batch_qty: 50,
                        category: 'Bread',
                        is_active: true,
                        active_version: 1,
                        ingredient_count: 5,
                        estimated_cost: 25.50,
                        ingredients: [
                            { id: 1, item_name: 'All Purpose Flour', item_sku: 'RM001', target_qty: 10, uom: 'kg', tolerance_min: 0.05, tolerance_max: 0.05 },
                            { id: 2, item_name: 'Sugar', item_sku: 'RM002', target_qty: 0.5, uom: 'kg', tolerance_min: 0.05, tolerance_max: 0.05 },
                            { id: 3, item_name: 'Yeast', item_sku: 'RM004', target_qty: 0.15, uom: 'kg', tolerance_min: 0.02, tolerance_max: 0.02 },
                            { id: 4, item_name: 'Salt', item_sku: 'RM005', target_qty: 0.2, uom: 'kg', tolerance_min: 0.05, tolerance_max: 0.05 },
                            { id: 5, item_name: 'Butter', item_sku: 'RM003', target_qty: 0.3, uom: 'kg', tolerance_min: 0.05, tolerance_max: 0.05 }
                        ]
                    },
                    {
                        recipe_id: 2,
                        name: 'Classic Croissant',
                        output_item_name: 'Croissant',
                        output_uom: 'pcs',
                        standard_batch_qty: 24,
                        category: 'Pastry',
                        is_active: true,
                        active_version: 2,
                        ingredient_count: 6,
                        estimated_cost: 18.75
                    }
                ];
            }
        },
        
        viewRecipe(recipe) {
            this.selectedRecipe = recipe;
            this.showDetailModal = true;
        },
        
        showAddModal() {
            this.editingRecipe = null;
            this.form = {
                name: '',
                output_item_id: '',
                standard_batch_qty: 100,
                category: '',
                notes: '',
                is_active: true,
                ingredients: [this.newIngredient()]
            };
            this.showModal = true;
        },
        
        editRecipe(recipe) {
            this.editingRecipe = recipe;
            this.form = {
                ...recipe,
                ingredients: recipe.ingredients?.map(i => ({
                    ingredient_item_id: i.item_id,
                    target_qty: i.target_qty,
                    uom: i.uom,
                    tolerance_min: (i.tolerance_min * 100).toFixed(1),
                    tolerance_max: (i.tolerance_max * 100).toFixed(1),
                    sequence_no: i.sequence_no || 1
                })) || [this.newIngredient()]
            };
            this.showDetailModal = false;
            this.showModal = true;
        },
        
        newIngredient() {
            return {
                sequence_no: this.form?.ingredients?.length + 1 || 1,
                ingredient_item_id: '',
                target_qty: '',
                uom: 'kg',
                tolerance_min: 5,
                tolerance_max: 5
            };
        },
        
        addIngredient() {
            this.form.ingredients.push(this.newIngredient());
        },
        
        removeIngredient(index) {
            if (this.form.ingredients.length > 1) {
                this.form.ingredients.splice(index, 1);
            }
        },
        
        async saveRecipe() {
            // Convert tolerance percentages to decimals
            const payload = {
                ...this.form,
                ingredients: this.form.ingredients.map(i => ({
                    ...i,
                    tolerance_min: parseFloat(i.tolerance_min) / 100,
                    tolerance_max: parseFloat(i.tolerance_max) / 100
                }))
            };
            
            try {
                const endpoint = this.editingRecipe 
                    ? `/api/recipes/update.php?id=${this.editingRecipe.recipe_id}`
                    : '/api/recipes/create.php';
                
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast(this.editingRecipe ? 'Recipe updated!' : 'Recipe created!');
                    this.showModal = false;
                    this.loadData();
                } else {
                    showToast(data.error?.message || 'Failed to save', 'error');
                }
            } catch (error) {
                showToast('Failed to save recipe', 'error');
            }
        },
        
        createVersion(recipe) {
            showToast('Creating new version...', 'info');
            // Would duplicate recipe with incremented version
        },
        
        formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        }
    };
}
</script>

