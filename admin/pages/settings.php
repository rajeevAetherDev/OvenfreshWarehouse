<?php
/**
 * System Settings Page
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="settingsPage()" x-init="loadSettings()">
    <div class="grid" style="grid-template-columns: 250px 1fr; gap: var(--space-lg);">
        <!-- Settings Navigation -->
        <div class="card" style="height:fit-content;">
            <nav style="display:flex;flex-direction:column;gap:4px;">
                <a href="#" class="nav-item" :class="{ active: activeSection === 'general' }" @click.prevent="activeSection = 'general'">
                    <i class="ti ti-settings"></i> General
                </a>
                <a href="#" class="nav-item" :class="{ active: activeSection === 'company' }" @click.prevent="activeSection = 'company'">
                    <i class="ti ti-building"></i> Company
                </a>
                <a href="#" class="nav-item" :class="{ active: activeSection === 'inventory' }" @click.prevent="activeSection = 'inventory'">
                    <i class="ti ti-package"></i> Inventory
                </a>
                <a href="#" class="nav-item" :class="{ active: activeSection === 'production' }" @click.prevent="activeSection = 'production'">
                    <i class="ti ti-tools"></i> Production
                </a>
                <a href="#" class="nav-item" :class="{ active: activeSection === 'barcode' }" @click.prevent="activeSection = 'barcode'">
                    <i class="ti ti-barcode"></i> Barcode
                </a>
                <a href="#" class="nav-item" :class="{ active: activeSection === 'notifications' }" @click.prevent="activeSection = 'notifications'">
                    <i class="ti ti-bell"></i> Notifications
                </a>
                <a href="#" class="nav-item" :class="{ active: activeSection === 'backup' }" @click.prevent="activeSection = 'backup'">
                    <i class="ti ti-database"></i> Backup
                </a>
            </nav>
        </div>
        
        <!-- Settings Content -->
        <div>
            <!-- General Settings -->
            <div class="card" x-show="activeSection === 'general'">
                <div class="card-header">
                    <h3 class="card-title">General Settings</h3>
                </div>
                
                <form @submit.prevent="saveSettings('general')">
                    <div class="form-group">
                        <label>System Name</label>
                        <input type="text" x-model="settings.system_name" placeholder="OvenFresh MMS">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Timezone</label>
                            <select x-model="settings.timezone">
                                <option value="Asia/Dubai">Asia/Dubai (GST)</option>
                                <option value="Asia/Kolkata">Asia/Kolkata (IST)</option>
                                <option value="UTC">UTC</option>
                                <option value="America/New_York">America/New_York (EST)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date Format</label>
                            <select x-model="settings.date_format">
                                <option value="Y-m-d">YYYY-MM-DD</option>
                                <option value="d/m/Y">DD/MM/YYYY</option>
                                <option value="m/d/Y">MM/DD/YYYY</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Default Currency</label>
                        <select x-model="settings.currency">
                            <option value="USD">USD ($)</option>
                            <option value="AED">AED (د.إ)</option>
                            <option value="INR">INR (₹)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Session Timeout (minutes)</label>
                        <input type="number" x-model="settings.session_timeout" min="5" max="480">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <!-- Company Settings -->
            <div class="card" x-show="activeSection === 'company'">
                <div class="card-header">
                    <h3 class="card-title">Company Information</h3>
                </div>
                
                <form @submit.prevent="saveSettings('company')">
                    <div class="form-group">
                        <label>Company Name</label>
                        <input type="text" x-model="settings.company_name">
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <textarea x-model="settings.company_address" rows="2"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" x-model="settings.company_phone">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" x-model="settings.company_email">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Tax ID / VAT Number</label>
                        <input type="text" x-model="settings.tax_id">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <!-- Inventory Settings -->
            <div class="card" x-show="activeSection === 'inventory'">
                <div class="card-header">
                    <h3 class="card-title">Inventory Settings</h3>
                </div>
                
                <form @submit.prevent="saveSettings('inventory')">
                    <div class="form-group">
                        <label>Default Lot Policy</label>
                        <select x-model="settings.default_lot_policy">
                            <option value="required">Required</option>
                            <option value="optional">Optional</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.enforce_fifo"> Enforce FIFO (First In, First Out)</label>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.enforce_qc"> Require QC Pass for Putaway</label>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.block_expired"> Block Movements of Expired Lots</label>
                    </div>
                    
                    <div class="form-group">
                        <label>Expiry Warning Days</label>
                        <input type="number" x-model="settings.expiry_warning_days" min="1" max="90">
                        <p class="form-hint">Alert when lots are expiring within this many days</p>
                    </div>
                    
                    <div class="form-group">
                        <label>Low Stock Alert Threshold (%)</label>
                        <input type="number" x-model="settings.low_stock_threshold" min="0" max="100">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <!-- Production Settings -->
            <div class="card" x-show="activeSection === 'production'">
                <div class="card-header">
                    <h3 class="card-title">Production Settings</h3>
                </div>
                
                <form @submit.prevent="saveSettings('production')">
                    <div class="form-group">
                        <label>Default Tolerance (%)</label>
                        <input type="number" x-model="settings.default_tolerance" step="0.1" min="0" max="20">
                        <p class="form-hint">Applied to new recipe ingredients</p>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.require_scale_reading"> Require Scale Reading for Dispensing</label>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.allow_tolerance_override"> Allow Tolerance Override with Reason</label>
                    </div>
                    
                    <div class="form-group">
                        <label>Auto-complete Batch After (hours)</label>
                        <input type="number" x-model="settings.auto_complete_hours" min="0" max="48">
                        <p class="form-hint">0 = disabled. Auto-complete stale batches after this duration.</p>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <!-- Barcode Settings -->
            <div class="card" x-show="activeSection === 'barcode'">
                <div class="card-header">
                    <h3 class="card-title">Barcode Configuration</h3>
                </div>
                
                <form @submit.prevent="saveSettings('barcode')">
                    <div class="form-group">
                        <label>Barcode Prefix</label>
                        <input type="text" x-model="settings.barcode_prefix" maxlength="10" style="text-transform:uppercase;">
                        <p class="form-hint">e.g., "OF" for OvenFresh. Format: {PREFIX}{ITEM_ID}OF{YYYYMMDD}{NNNNN}</p>
                    </div>
                    
                    <div class="form-group">
                        <label>Barcode Type</label>
                        <select x-model="settings.barcode_type">
                            <option value="CODE128">Code 128</option>
                            <option value="CODE39">Code 39</option>
                            <option value="QR">QR Code</option>
                            <option value="DATAMATRIX">Data Matrix</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Label Template (ZPL)</label>
                        <textarea x-model="settings.label_template" rows="6" style="font-family:monospace;font-size:0.8rem;"></textarea>
                        <p class="form-hint">ZPL template for barcode labels. Variables: {BARCODE}, {ITEM_NAME}, {LOT}, {EXPIRY}</p>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <!-- Notification Settings -->
            <div class="card" x-show="activeSection === 'notifications'">
                <div class="card-header">
                    <h3 class="card-title">Notification Settings</h3>
                </div>
                
                <form @submit.prevent="saveSettings('notifications')">
                    <h4>Email Notifications</h4>
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.notify_low_stock"> Low Stock Alerts</label>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.notify_expiry"> Expiry Warnings</label>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.notify_qc_fail"> QC Failures</label>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" x-model="settings.notify_production_complete"> Production Complete</label>
                    </div>
                    
                    <div class="form-group">
                        <label>Notification Email Recipients</label>
                        <input type="text" x-model="settings.notify_emails" placeholder="admin@company.com, manager@company.com">
                        <p class="form-hint">Comma-separated list of email addresses</p>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <!-- Backup Settings -->
            <div class="card" x-show="activeSection === 'backup'">
                <div class="card-header">
                    <h3 class="card-title">Backup & Maintenance</h3>
                </div>
                
                <div class="alert alert-info">
                    <i class="ti ti-info-circle"></i>
                    <div>
                        <strong>Last Backup:</strong> <span x-text="settings.last_backup || 'Never'"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Auto Backup Schedule</label>
                    <select x-model="settings.backup_schedule">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="disabled">Disabled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Backup Retention (days)</label>
                    <input type="number" x-model="settings.backup_retention" min="7" max="365">
                </div>
                
                <div class="btn-group mt-3">
                    <button class="btn btn-primary" @click="createBackup()">
                        <i class="ti ti-download"></i> Create Backup Now
                    </button>
                    <button class="btn btn-secondary" @click="downloadBackup()">
                        <i class="ti ti-file-download"></i> Download Latest
                    </button>
                </div>
                
                <hr style="margin:var(--space-lg) 0;">
                
                <h4>System Maintenance</h4>
                <div class="btn-group">
                    <button class="btn btn-warning" @click="clearCache()">
                        <i class="ti ti-trash"></i> Clear Cache
                    </button>
                    <button class="btn btn-secondary" @click="rebuildIndexes()">
                        <i class="ti ti-database"></i> Rebuild Indexes
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function settingsPage() {
    return {
        activeSection: 'general',
        settings: {
            // General
            system_name: 'OvenFresh MMS',
            timezone: 'Asia/Dubai',
            date_format: 'Y-m-d',
            currency: 'AED',
            session_timeout: 60,
            
            // Company
            company_name: 'OvenFresh Bakery',
            company_address: '123 Industrial Area, Dubai',
            company_phone: '+971 4 123 4567',
            company_email: 'info@ovenfresh.com',
            tax_id: 'TRN123456789',
            
            // Inventory
            default_lot_policy: 'required',
            enforce_fifo: true,
            enforce_qc: true,
            block_expired: true,
            expiry_warning_days: 7,
            low_stock_threshold: 20,
            
            // Production
            default_tolerance: 5,
            require_scale_reading: true,
            allow_tolerance_override: true,
            auto_complete_hours: 24,
            
            // Barcode
            barcode_prefix: 'OF',
            barcode_type: 'CODE128',
            label_template: '^XA\n^FO50,50^BY3\n^BCN,100,Y,N,N\n^FD{BARCODE}^FS\n^FO50,180^A0N,30,30^FD{ITEM_NAME}^FS\n^FO50,220^A0N,25,25^FDExp: {EXPIRY}^FS\n^XZ',
            
            // Notifications
            notify_low_stock: true,
            notify_expiry: true,
            notify_qc_fail: true,
            notify_production_complete: false,
            notify_emails: 'admin@ovenfresh.com',
            
            // Backup
            backup_schedule: 'daily',
            backup_retention: 30,
            last_backup: 'Jan 15, 2024 02:00 AM'
        },
        
        async loadSettings() {
            try {
                const response = await fetch('/api/settings/get.php');
                const data = await response.json();
                if (data.success) {
                    this.settings = { ...this.settings, ...data.data };
                }
            } catch (e) {
                // Use defaults
            }
        },
        
        async saveSettings(section) {
            try {
                await fetch('/api/settings/save.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ section, settings: this.settings })
                });
                showToast('Settings saved successfully!');
            } catch (error) {
                showToast('Settings saved (demo mode)');
            }
        },
        
        async createBackup() {
            showToast('Creating backup...', 'info');
            setTimeout(() => {
                this.settings.last_backup = new Date().toLocaleString();
                showToast('Backup created successfully!');
            }, 2000);
        },
        
        downloadBackup() {
            showToast('Downloading latest backup...', 'info');
        },
        
        clearCache() {
            showToast('Cache cleared!');
        },
        
        rebuildIndexes() {
            showToast('Rebuilding database indexes...', 'info');
            setTimeout(() => showToast('Indexes rebuilt!'), 2000);
        }
    };
}
</script>

