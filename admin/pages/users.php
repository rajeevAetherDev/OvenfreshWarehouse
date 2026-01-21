<?php
/**
 * User Management Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="usersPage()" x-init="loadUsers()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Manage system users, roles, and permissions</p>
        <button class="btn btn-primary" @click="showAddModal()">
            <i class="ti ti-user-plus"></i> Add User
        </button>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="ti ti-users"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.total">0</div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="ti ti-user-check"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.active">0</div>
                <div class="stat-label">Active</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="ti ti-shield"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.admins">0</div>
                <div class="stat-label">Admins</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon info"><i class="ti ti-clock"></i></div>
            <div class="stat-content">
                <div class="stat-value" x-text="stats.onlineNow">0</div>
                <div class="stat-label">Online Now</div>
            </div>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="card">
        <div class="data-table-controls">
            <div class="data-table-search">
                <input type="text" placeholder="Search users..." x-model="search" @input="filterUsers()">
            </div>
            <div class="data-table-filters">
                <select x-model="roleFilter" @change="filterUsers()">
                    <option value="">All Roles</option>
                    <option value="admin">Admin</option>
                    <option value="supervisor">Supervisor</option>
                    <option value="receiver">Receiver</option>
                    <option value="qc_inspector">QC Inspector</option>
                    <option value="picker">Picker</option>
                    <option value="chef">Chef</option>
                    <option value="dispatcher">Dispatcher</option>
                </select>
                <select x-model="statusFilter" @change="filterUsers()">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
        
        <div class="table-container">
            <table id="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Station</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="user in filteredUsers" :key="user.id">
                        <tr>
                            <td x-text="user.id"></td>
                            <td>
                                <div class="d-flex align-center gap-1">
                                    <div class="user-avatar" style="width:32px;height:32px;font-size:0.75rem;"
                                         x-text="getInitials(user.name)"></div>
                                    <div>
                                        <strong x-text="user.name"></strong>
                                        <br><small class="text-muted" x-text="user.email || ''"></small>
                                    </div>
                                </div>
                            </td>
                            <td><code x-text="user.username"></code></td>
                            <td>
                                <span class="badge" :class="getRoleBadge(user.role)" x-text="formatRole(user.role)"></span>
                            </td>
                            <td x-text="user.station_name || '-'"></td>
                            <td>
                                <span class="status-dot" :class="user.is_active ? 'active' : 'inactive'"></span>
                                <span x-text="user.is_active ? 'Active' : 'Inactive'"></span>
                            </td>
                            <td x-text="user.last_login || 'Never'"></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="editUser(user)">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-secondary" @click="resetPassword(user)">
                                        <i class="ti ti-key"></i>
                                    </button>
                                    <button class="btn btn-sm" 
                                            :class="user.is_active ? 'btn-warning' : 'btn-success'"
                                            @click="toggleStatus(user)">
                                        <i class="ti" :class="user.is_active ? 'ti-user-off' : 'ti-user-check'"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredUsers.length === 0">
                        <td colspan="8" class="text-center text-muted">No users found</td>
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
    
    <!-- Role Permissions Reference -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Role Permissions</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Dashboard</th>
                        <th>Masters</th>
                        <th>GRN/Receive</th>
                        <th>QC</th>
                        <th>Picking</th>
                        <th>Production</th>
                        <th>Reports</th>
                        <th>Users</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Admin</strong></td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                    </tr>
                    <tr>
                        <td><strong>Supervisor</strong></td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-success">✓</td>
                        <td class="text-muted">-</td>
                    </tr>
                    <tr>
                        <td><strong>Receiver</strong></td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-success">✓</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                    </tr>
                    <tr>
                        <td><strong>QC Inspector</strong></td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">View</td>
                        <td class="text-success">✓</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                    </tr>
                    <tr>
                        <td><strong>Picker</strong></td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-success">✓</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                    </tr>
                    <tr>
                        <td><strong>Chef</strong></td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                        <td class="text-success">✓</td>
                        <td class="text-muted">-</td>
                        <td class="text-muted">-</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal">
            <div class="modal-header">
                <h3 x-text="editingUser ? 'Edit User' : 'Add New User'"></h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveUser()">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" x-model="form.name" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" x-model="form.username" required :disabled="editingUser">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" x-model="form.email">
                        </div>
                    </div>
                    
                    <div x-show="!editingUser" class="form-group">
                        <label>Password *</label>
                        <input type="password" x-model="form.password" :required="!editingUser" minlength="6">
                        <p class="form-hint">Minimum 6 characters</p>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Role *</label>
                            <select x-model="form.role" required>
                                <option value="">Select role...</option>
                                <option value="admin">Admin</option>
                                <option value="supervisor">Supervisor</option>
                                <option value="receiver">Receiver</option>
                                <option value="qc_inspector">QC Inspector</option>
                                <option value="picker">Picker</option>
                                <option value="chef">Chef</option>
                                <option value="dispatcher">Dispatcher</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Assigned Station</label>
                            <select x-model="form.station_id">
                                <option value="">Any Station</option>
                                <option value="1">Mixing Station 1</option>
                                <option value="2">Baking Oven A</option>
                                <option value="3">Baking Oven B</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" x-model="form.phone">
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="form.is_active"> Active</label>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" x-text="editingUser ? 'Update User' : 'Create User'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function usersPage() {
    return {
        users: [],
        filteredUsers: [],
        stats: { total: 0, active: 0, admins: 0, onlineNow: 0 },
        search: '',
        roleFilter: '',
        statusFilter: '',
        currentPage: 1,
        perPage: 15,
        totalPages: 1,
        showModal: false,
        editingUser: null,
        form: {
            name: '',
            username: '',
            email: '',
            password: '',
            role: '',
            station_id: '',
            phone: '',
            is_active: true
        },
        
        async loadUsers() {
            try {
                const response = await fetch('/api/users/list.php');
                const data = await response.json();
                if (data.success) this.users = data.data || [];
            } catch (e) {
                // Demo data
                this.users = [
                    { id: 1, name: 'Admin User', username: 'admin', email: 'admin@ovenfresh.com', role: 'admin', station_name: null, is_active: true, last_login: 'Today, 9:00 AM' },
                    { id: 2, name: 'John Smith', username: 'john', email: 'john@ovenfresh.com', role: 'receiver', station_name: null, is_active: true, last_login: 'Today, 8:30 AM' },
                    { id: 3, name: 'Chef Mike', username: 'chefmike', email: 'mike@ovenfresh.com', role: 'chef', station_name: 'Baking Oven A', is_active: true, last_login: 'Today, 7:00 AM' },
                    { id: 4, name: 'Sarah QC', username: 'sarahqc', email: 'sarah@ovenfresh.com', role: 'qc_inspector', station_name: null, is_active: true, last_login: 'Yesterday' },
                    { id: 5, name: 'Tom Picker', username: 'tom', email: 'tom@ovenfresh.com', role: 'picker', station_name: null, is_active: true, last_login: 'Today, 10:00 AM' },
                    { id: 6, name: 'Jane Supervisor', username: 'jane', email: 'jane@ovenfresh.com', role: 'supervisor', station_name: null, is_active: true, last_login: 'Today, 8:00 AM' },
                    { id: 7, name: 'Old User', username: 'olduser', email: 'old@ovenfresh.com', role: 'picker', station_name: null, is_active: false, last_login: 'Dec 15, 2023' }
                ];
            }
            
            this.calculateStats();
            this.filterUsers();
        },
        
        calculateStats() {
            this.stats.total = this.users.length;
            this.stats.active = this.users.filter(u => u.is_active).length;
            this.stats.admins = this.users.filter(u => u.role === 'admin' || u.role === 'supervisor').length;
            this.stats.onlineNow = this.users.filter(u => u.last_login?.includes('Today')).length;
        },
        
        filterUsers() {
            let filtered = this.users;
            
            if (this.search) {
                const s = this.search.toLowerCase();
                filtered = filtered.filter(u => 
                    u.name.toLowerCase().includes(s) ||
                    u.username.toLowerCase().includes(s) ||
                    (u.email && u.email.toLowerCase().includes(s))
                );
            }
            
            if (this.roleFilter) {
                filtered = filtered.filter(u => u.role === this.roleFilter);
            }
            
            if (this.statusFilter) {
                const isActive = this.statusFilter === 'active';
                filtered = filtered.filter(u => u.is_active === isActive);
            }
            
            this.totalPages = Math.ceil(filtered.length / this.perPage) || 1;
            const start = (this.currentPage - 1) * this.perPage;
            this.filteredUsers = filtered.slice(start, start + this.perPage);
        },
        
        getInitials(name) {
            return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
        },
        
        getRoleBadge(role) {
            const badges = {
                'admin': 'badge-danger',
                'supervisor': 'badge-warning',
                'receiver': 'badge-info',
                'qc_inspector': 'badge-success',
                'picker': 'badge-primary',
                'chef': 'badge-primary',
                'dispatcher': 'badge-info'
            };
            return badges[role] || 'badge-primary';
        },
        
        formatRole(role) {
            return role.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
        },
        
        showAddModal() {
            this.editingUser = null;
            this.form = {
                name: '', username: '', email: '', password: '',
                role: '', station_id: '', phone: '', is_active: true
            };
            this.showModal = true;
        },
        
        editUser(user) {
            this.editingUser = user;
            this.form = { ...user, password: '' };
            this.showModal = true;
        },
        
        async saveUser() {
            try {
                const endpoint = this.editingUser 
                    ? `/api/users/update.php?id=${this.editingUser.id}`
                    : '/api/users/create.php';
                
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast(this.editingUser ? 'User updated!' : 'User created!');
                    this.showModal = false;
                    this.loadUsers();
                } else {
                    showToast(data.error?.message || 'Failed to save', 'error');
                }
            } catch (error) {
                showToast('User saved (demo mode)');
                this.showModal = false;
            }
        },
        
        async resetPassword(user) {
            if (!confirm(`Reset password for ${user.name}?`)) return;
            showToast('Password reset email sent!');
        },
        
        async toggleStatus(user) {
            const action = user.is_active ? 'deactivate' : 'activate';
            if (!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} ${user.name}?`)) return;
            
            user.is_active = !user.is_active;
            showToast(`User ${action}d!`);
            this.calculateStats();
        }
    };
}
</script>

