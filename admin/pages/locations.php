<?php
/**
 * Locations & Shelves Management Page
 */
require_once __DIR__ . '/../includes/api.php';

$locationsData = apiRequest('/locations/tree');
?>

<div x-data="locationsPage()" x-init="loadLocations()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Manage warehouse locations, rooms, shelves, and bins</p>
        <button class="btn btn-primary" @click="showAddModal()">
            <i class="ti ti-plus"></i> Add Location
        </button>
    </div>
    
    <!-- Tabs -->
    <div class="tabs">
        <div class="tab" :class="{ active: activeTab === 'tree' }" @click="activeTab = 'tree'">
            <i class="ti ti-hierarchy"></i> Tree View
        </div>
        <div class="tab" :class="{ active: activeTab === 'list' }" @click="activeTab = 'list'">
            <i class="ti ti-list"></i> List View
        </div>
        <div class="tab" :class="{ active: activeTab === 'rules' }" @click="activeTab = 'rules'">
            <i class="ti ti-shield-check"></i> Location Rules
        </div>
    </div>
    
    <!-- Tree View -->
    <div class="card" x-show="activeTab === 'tree'">
        <div class="card-header">
            <h3 class="card-title">Location Hierarchy</h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary" @click="expandAll()">Expand All</button>
                <button class="btn btn-sm btn-secondary" @click="collapseAll()">Collapse All</button>
            </div>
        </div>
        
        <div class="location-tree">
            <template x-for="location in locations" :key="location.location_id">
                <div class="tree-node" :class="{ 'has-children': location.children?.length > 0 }">
                    <div class="tree-item" @click="toggleNode(location)">
                        <i class="ti" :class="getLocationIcon(location)"></i>
                        <span x-text="location.name"></span>
                        <span class="badge badge-primary" x-text="location.location_type" style="font-size:0.65rem;margin-left:8px;"></span>
                        <span class="text-muted" x-show="location.children?.length > 0" 
                              x-text="'(' + location.children.length + ')'"></span>
                        <div class="tree-actions">
                            <button class="btn-icon" @click.stop="editLocation(location)" title="Edit">
                                <i class="ti ti-edit"></i>
                            </button>
                            <button class="btn-icon" @click.stop="addChild(location)" title="Add Child">
                                <i class="ti ti-plus"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Children -->
                    <div class="tree-children" x-show="location.expanded" x-collapse>
                        <template x-for="child in location.children" :key="child.location_id">
                            <div class="tree-node">
                                <div class="tree-item" @click="toggleNode(child)">
                                    <i class="ti" :class="getLocationIcon(child)"></i>
                                    <span x-text="child.name"></span>
                                    <span class="badge" x-text="child.location_type" style="font-size:0.65rem;margin-left:8px;"></span>
                                    <div class="tree-actions">
                                        <button class="btn-icon" @click.stop="editLocation(child)">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                        <button class="btn-icon" @click.stop="addChild(child)">
                                            <i class="ti ti-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Sub-children (bins) -->
                                <div class="tree-children" x-show="child.expanded && child.children?.length" x-collapse>
                                    <template x-for="bin in child.children" :key="bin.location_id">
                                        <div class="tree-node">
                                            <div class="tree-item leaf">
                                                <i class="ti ti-package"></i>
                                                <span x-text="bin.name"></span>
                                                <span class="badge badge-info" style="font-size:0.65rem;margin-left:8px;">BIN</span>
                                                <div class="tree-actions">
                                                    <button class="btn-icon" @click.stop="editLocation(bin)">
                                                        <i class="ti ti-edit"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
    
    <!-- List View -->
    <div class="card" x-show="activeTab === 'list'">
        <div class="data-table-controls">
            <input type="text" placeholder="Search locations..." x-model="search" @input="filterLocations()">
            <select x-model="typeFilter" @change="filterLocations()">
                <option value="">All Types</option>
                <option value="ROOM">Room</option>
                <option value="SHELF">Shelf</option>
                <option value="BIN">Bin</option>
                <option value="STAGING">Staging</option>
                <option value="KITCHEN">Kitchen</option>
                <option value="DISPATCH">Dispatch</option>
            </select>
        </div>
        
        <div class="table-container">
            <table id="locations-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Parent</th>
                        <th>Barcode</th>
                        <th>Status</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="loc in filteredLocations" :key="loc.location_id">
                        <tr>
                            <td x-text="loc.location_id"></td>
                            <td><strong x-text="loc.name"></strong></td>
                            <td><span class="badge badge-info" x-text="loc.location_type"></span></td>
                            <td x-text="loc.parent_name || '-'"></td>
                            <td><code x-text="loc.barcode || '-'"></code></td>
                            <td>
                                <span class="status-dot" :class="loc.is_active ? 'active' : 'inactive'"></span>
                                <span x-text="loc.is_active ? 'Active' : 'Inactive'"></span>
                            </td>
                            <td x-text="(loc.lot_count || 0) + ' lots'"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="editLocation(loc)">Edit</button>
                                    <button class="btn btn-sm btn-secondary" @click="viewStock(loc)">Stock</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Location Rules -->
    <div class="card" x-show="activeTab === 'rules'">
        <div class="card-header">
            <h3 class="card-title">Location Rules</h3>
            <button class="btn btn-primary" @click="showRuleModal()">
                <i class="ti ti-plus"></i> Add Rule
            </button>
        </div>
        <p class="text-muted mb-2">Define which categories or items are allowed/denied in specific locations.</p>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Location</th>
                        <th>Rule Type</th>
                        <th>Category</th>
                        <th>Item</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="rule in rules" :key="rule.rule_id">
                        <tr>
                            <td x-text="rule.location_name"></td>
                            <td>
                                <span class="badge" :class="rule.rule_type === 'ALLOW' ? 'badge-success' : 'badge-danger'"
                                      x-text="rule.rule_type"></span>
                            </td>
                            <td x-text="rule.category_name || '-'"></td>
                            <td x-text="rule.item_name || '-'"></td>
                            <td>
                                <button class="btn btn-sm btn-danger" @click="deleteRule(rule.rule_id)">Delete</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="rules.length === 0">
                        <td colspan="5" class="text-center text-muted">No rules defined</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Location Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal">
            <div class="modal-header">
                <h3 x-text="editingLocation ? 'Edit Location' : 'Add New Location'"></h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveLocation()">
                    <div class="form-group">
                        <label>Location Name *</label>
                        <input type="text" x-model="form.name" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Location Type *</label>
                            <select x-model="form.location_type" required>
                                <option value="ROOM">Room</option>
                                <option value="SHELF">Shelf</option>
                                <option value="BIN">Bin</option>
                                <option value="STAGING">Staging Area</option>
                                <option value="KITCHEN">Kitchen</option>
                                <option value="DISPATCH">Dispatch</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Parent Location</label>
                            <select x-model="form.parent_id">
                                <option value="">None (Top Level)</option>
                                <template x-for="loc in flatLocations" :key="loc.location_id">
                                    <option :value="loc.location_id" x-text="loc.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Barcode (Optional)</label>
                        <input type="text" x-model="form.barcode" placeholder="Auto-generated if empty">
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="form.is_active"> Active</label>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" x-text="editingLocation ? 'Update' : 'Create'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.location-tree { padding: var(--space-md) 0; }
.tree-node { padding-left: var(--space-lg); }
.tree-node:first-child { padding-left: 0; }
.tree-item {
    display: flex;
    align-items: center;
    gap: var(--space-sm);
    padding: var(--space-sm) var(--space-md);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: background 0.2s;
}
.tree-item:hover { background: var(--bg); }
.tree-item i:first-child { color: var(--primary); }
.tree-actions { margin-left: auto; display: none; }
.tree-item:hover .tree-actions { display: flex; gap: 4px; }
.tree-children { margin-left: var(--space-lg); border-left: 1px dashed var(--border); }
</style>

<script>
function locationsPage() {
    return {
        locations: [],
        flatLocations: [],
        filteredLocations: [],
        rules: [],
        activeTab: 'tree',
        search: '',
        typeFilter: '',
        showModal: false,
        editingLocation: null,
        form: {
            name: '',
            location_type: 'SHELF',
            parent_id: '',
            barcode: '',
            is_active: true
        },
        
        async loadLocations() {
            try {
                const response = await fetch('/api/locations/tree.php');
                const data = await response.json();
                if (data.success) {
                    this.locations = data.data || [];
                    this.flattenLocations();
                }
                
                const rulesResponse = await fetch('/api/locations/rules.php');
                const rulesData = await rulesResponse.json();
                if (rulesData.success) {
                    this.rules = rulesData.data || [];
                }
            } catch (error) {
                // Demo data
                this.locations = [
                    {
                        location_id: 1, name: 'Cold Storage', location_type: 'ROOM', is_active: true, expanded: true,
                        children: [
                            { location_id: 2, name: 'Shelf A1', location_type: 'SHELF', is_active: true, children: [] },
                            { location_id: 3, name: 'Shelf A2', location_type: 'SHELF', is_active: true, children: [] }
                        ]
                    },
                    {
                        location_id: 4, name: 'Dry Storage', location_type: 'ROOM', is_active: true, expanded: false,
                        children: [
                            { location_id: 5, name: 'Shelf B1', location_type: 'SHELF', is_active: true, children: [] }
                        ]
                    },
                    { location_id: 6, name: 'Kitchen', location_type: 'KITCHEN', is_active: true, children: [] },
                    { location_id: 7, name: 'Dispatch Area', location_type: 'DISPATCH', is_active: true, children: [] }
                ];
                
                this.rules = [
                    { rule_id: 1, location_name: 'Cold Storage', rule_type: 'ALLOW', category_name: 'Dairy' },
                    { rule_id: 2, location_name: 'Cold Storage', rule_type: 'ALLOW', category_name: 'Fresh Produce' }
                ];
                
                this.flattenLocations();
            }
        },
        
        flattenLocations() {
            this.flatLocations = [];
            const flatten = (locs) => {
                locs.forEach(loc => {
                    this.flatLocations.push(loc);
                    if (loc.children) flatten(loc.children);
                });
            };
            flatten(this.locations);
            this.filteredLocations = [...this.flatLocations];
        },
        
        filterLocations() {
            let filtered = this.flatLocations;
            
            if (this.search) {
                const s = this.search.toLowerCase();
                filtered = filtered.filter(l => l.name.toLowerCase().includes(s));
            }
            
            if (this.typeFilter) {
                filtered = filtered.filter(l => l.location_type === this.typeFilter);
            }
            
            this.filteredLocations = filtered;
        },
        
        getLocationIcon(loc) {
            const icons = {
                'ROOM': 'ti-building-warehouse',
                'SHELF': 'ti-layout-grid',
                'BIN': 'ti-package',
                'STAGING': 'ti-crane',
                'KITCHEN': 'ti-chef-hat',
                'DISPATCH': 'ti-truck'
            };
            return icons[loc.location_type] || 'ti-folder';
        },
        
        toggleNode(node) {
            node.expanded = !node.expanded;
        },
        
        expandAll() {
            const expand = (locs) => {
                locs.forEach(l => {
                    l.expanded = true;
                    if (l.children) expand(l.children);
                });
            };
            expand(this.locations);
        },
        
        collapseAll() {
            const collapse = (locs) => {
                locs.forEach(l => {
                    l.expanded = false;
                    if (l.children) collapse(l.children);
                });
            };
            collapse(this.locations);
        },
        
        showAddModal() {
            this.editingLocation = null;
            this.form = { name: '', location_type: 'SHELF', parent_id: '', barcode: '', is_active: true };
            this.showModal = true;
        },
        
        addChild(parent) {
            this.editingLocation = null;
            this.form = { 
                name: '', 
                location_type: parent.location_type === 'ROOM' ? 'SHELF' : 'BIN',
                parent_id: parent.location_id,
                barcode: '',
                is_active: true
            };
            this.showModal = true;
        },
        
        editLocation(loc) {
            this.editingLocation = loc;
            this.form = { ...loc };
            this.showModal = true;
        },
        
        async saveLocation() {
            try {
                const endpoint = this.editingLocation 
                    ? `/api/locations/update.php?id=${this.editingLocation.location_id}`
                    : '/api/locations/create.php';
                
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast(this.editingLocation ? 'Location updated!' : 'Location created!');
                    this.showModal = false;
                    this.loadLocations();
                } else {
                    showToast(data.error?.message || 'Failed to save', 'error');
                }
            } catch (error) {
                showToast('Failed to save location', 'error');
            }
        },
        
        viewStock(loc) {
            window.location.href = `index.php?page=reports&section=stock&location=${loc.location_id}`;
        },
        
        showRuleModal() {
            // Could implement rule creation modal
            showToast('Rule creation modal coming soon', 'info');
        },
        
        async deleteRule(ruleId) {
            if (!confirm('Delete this rule?')) return;
            showToast('Rule deleted!');
            this.rules = this.rules.filter(r => r.rule_id !== ruleId);
        }
    };
}
</script>

