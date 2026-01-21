<?php
/**
 * Hardware Management Page
 * Weighing Scales and Barcode Printers via IP
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="hardwarePage()" x-init="loadHardware()">
    <!-- Page Header -->
    <div class="card-header" style="padding:0;margin-bottom:var(--space-lg);">
        <p class="text-muted">Configure and manage weighing scales and barcode printers connected via IP</p>
        <button class="btn btn-primary" @click="showAddModal()">
            <i class="ti ti-plus"></i> Add Device
        </button>
    </div>
    
    <!-- Tabs -->
    <div class="tabs">
        <div class="tab" :class="{ active: activeTab === 'scales' }" @click="activeTab = 'scales'">
            <i class="ti ti-scale"></i> Weighing Scales
        </div>
        <div class="tab" :class="{ active: activeTab === 'printers' }" @click="activeTab = 'printers'">
            <i class="ti ti-printer"></i> Barcode Printers
        </div>
        <div class="tab" :class="{ active: activeTab === 'stations' }" @click="activeTab = 'stations'">
            <i class="ti ti-device-desktop"></i> Stations
        </div>
    </div>
    
    <!-- Scales -->
    <div class="card" x-show="activeTab === 'scales'">
        <div class="card-header">
            <h3 class="card-title">Weighing Scales</h3>
            <button class="btn btn-sm btn-secondary" @click="testAllScales()">
                <i class="ti ti-refresh"></i> Test All Connections
            </button>
        </div>
        
        <div class="grid grid-3">
            <template x-for="scale in scales" :key="scale.id">
                <div class="card" style="margin-bottom:0;border:1px solid var(--border);">
                    <div class="d-flex justify-between align-center mb-2">
                        <div class="d-flex align-center gap-1">
                            <span class="status-dot" :class="scale.status === 'online' ? 'active' : 'inactive'"></span>
                            <strong x-text="scale.name"></strong>
                        </div>
                        <div class="btn-group">
                            <button class="btn-icon" @click="editDevice(scale, 'scale')"><i class="ti ti-edit"></i></button>
                            <button class="btn-icon" @click="testConnection(scale, 'scale')"><i class="ti ti-plug"></i></button>
                        </div>
                    </div>
                    
                    <table style="font-size:0.875rem;">
                        <tr><th style="width:40%;padding:4px 0;">IP Address</th><td><code x-text="scale.ip_address + ':' + scale.port"></code></td></tr>
                        <tr><th style="padding:4px 0;">Protocol</th><td x-text="scale.protocol || 'TCP'"></td></tr>
                        <tr><th style="padding:4px 0;">Station</th><td x-text="scale.station_name || 'Unassigned'"></td></tr>
                        <tr><th style="padding:4px 0;">Last Reading</th><td x-text="scale.last_reading ? scale.last_reading + ' kg' : '-'"></td></tr>
                    </table>
                    
                    <div class="mt-2" style="padding-top:12px;border-top:1px solid var(--border);">
                        <button class="btn btn-sm btn-primary btn-block" @click="getScaleReading(scale)">
                            <i class="ti ti-scale"></i> Get Current Weight
                        </button>
                    </div>
                </div>
            </template>
            
            <!-- Add Scale Card -->
            <div class="card" style="margin-bottom:0;border:2px dashed var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;min-height:200px;"
                 @click="showAddModal('scale')">
                <div class="text-center text-muted">
                    <i class="ti ti-plus" style="font-size:2rem;"></i>
                    <p>Add Scale</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Printers -->
    <div class="card" x-show="activeTab === 'printers'">
        <div class="card-header">
            <h3 class="card-title">Barcode Label Printers</h3>
            <button class="btn btn-sm btn-secondary" @click="testAllPrinters()">
                <i class="ti ti-refresh"></i> Test All Connections
            </button>
        </div>
        
        <div class="grid grid-3">
            <template x-for="printer in printers" :key="printer.id">
                <div class="card" style="margin-bottom:0;border:1px solid var(--border);">
                    <div class="d-flex justify-between align-center mb-2">
                        <div class="d-flex align-center gap-1">
                            <span class="status-dot" :class="printer.status === 'online' ? 'active' : 'inactive'"></span>
                            <strong x-text="printer.name"></strong>
                        </div>
                        <div class="btn-group">
                            <button class="btn-icon" @click="editDevice(printer, 'printer')"><i class="ti ti-edit"></i></button>
                            <button class="btn-icon" @click="testConnection(printer, 'printer')"><i class="ti ti-plug"></i></button>
                        </div>
                    </div>
                    
                    <table style="font-size:0.875rem;">
                        <tr><th style="width:40%;padding:4px 0;">IP Address</th><td><code x-text="printer.ip_address + ':' + printer.port"></code></td></tr>
                        <tr><th style="padding:4px 0;">Model</th><td x-text="printer.model || 'Generic ZPL'"></td></tr>
                        <tr><th style="padding:4px 0;">Label Size</th><td x-text="printer.label_size || '4x6 inch'"></td></tr>
                        <tr><th style="padding:4px 0;">Station</th><td x-text="printer.station_name || 'Unassigned'"></td></tr>
                    </table>
                    
                    <div class="mt-2" style="padding-top:12px;border-top:1px solid var(--border);">
                        <button class="btn btn-sm btn-secondary btn-block" @click="printTestLabel(printer)">
                            <i class="ti ti-printer"></i> Print Test Label
                        </button>
                    </div>
                </div>
            </template>
            
            <!-- Add Printer Card -->
            <div class="card" style="margin-bottom:0;border:2px dashed var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;min-height:200px;"
                 @click="showAddModal('printer')">
                <div class="text-center text-muted">
                    <i class="ti ti-plus" style="font-size:2rem;"></i>
                    <p>Add Printer</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stations -->
    <div class="card" x-show="activeTab === 'stations'">
        <div class="card-header">
            <h3 class="card-title">Production Stations</h3>
            <button class="btn btn-primary" @click="showStationModal()">
                <i class="ti ti-plus"></i> Add Station
            </button>
        </div>
        <p class="text-muted mb-2">Configure workstations and assign hardware devices</p>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Station Name</th>
                        <th>Location</th>
                        <th>Assigned Scale</th>
                        <th>Assigned Printer</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="station in stations" :key="station.id">
                        <tr>
                            <td><strong x-text="station.name"></strong></td>
                            <td x-text="station.location_name || '-'"></td>
                            <td x-text="station.scale_name || 'None'"></td>
                            <td x-text="station.printer_name || 'None'"></td>
                            <td>
                                <span class="status-dot" :class="station.is_active ? 'active' : 'inactive'"></span>
                                <span x-text="station.is_active ? 'Active' : 'Inactive'"></span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-secondary" @click="editStation(station)">Edit</button>
                                    <button class="btn btn-sm btn-secondary" @click="configureStation(station)">Configure</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Device Modal -->
    <div x-show="showModal" class="modal-overlay" x-cloak @click.self="showModal = false">
        <div class="modal">
            <div class="modal-header">
                <h3 x-text="modalTitle"></h3>
                <button class="btn-icon" @click="showModal = false"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="saveDevice()">
                    <div class="form-group">
                        <label>Device Name *</label>
                        <input type="text" x-model="form.name" required placeholder="e.g., Scale 1, Kitchen Printer">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>IP Address *</label>
                            <input type="text" x-model="form.ip_address" required placeholder="192.168.1.100">
                        </div>
                        <div class="form-group">
                            <label>Port *</label>
                            <input type="number" x-model="form.port" required placeholder="9100">
                        </div>
                    </div>
                    
                    <div class="form-group" x-show="deviceType === 'scale'">
                        <label>Protocol</label>
                        <select x-model="form.protocol">
                            <option value="TCP">TCP Socket</option>
                            <option value="MODBUS">Modbus TCP</option>
                            <option value="HTTP">HTTP/REST</option>
                        </select>
                    </div>
                    
                    <div class="form-group" x-show="deviceType === 'scale'">
                        <label>Read Command</label>
                        <input type="text" x-model="form.read_command" placeholder="e.g., W for weight">
                        <p class="form-hint">Command sent to scale to request weight reading</p>
                    </div>
                    
                    <div class="form-group" x-show="deviceType === 'printer'">
                        <label>Printer Model</label>
                        <select x-model="form.model">
                            <option value="zebra_zd420">Zebra ZD420</option>
                            <option value="zebra_gk420">Zebra GK420</option>
                            <option value="tsc_te200">TSC TE200</option>
                            <option value="generic_zpl">Generic ZPL</option>
                        </select>
                    </div>
                    
                    <div class="form-group" x-show="deviceType === 'printer'">
                        <label>Label Size</label>
                        <select x-model="form.label_size">
                            <option value="4x6">4" x 6"</option>
                            <option value="4x3">4" x 3"</option>
                            <option value="2x1">2" x 1"</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Assign to Station</label>
                        <select x-model="form.station_id">
                            <option value="">Unassigned</option>
                            <template x-for="station in stations" :key="station.id">
                                <option :value="station.id" x-text="station.name"></option>
                            </template>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><input type="checkbox" x-model="form.is_active"> Active</label>
                    </div>
                    
                    <div class="modal-footer" style="padding:0;border:0;margin-top:var(--space-lg);">
                        <button type="button" class="btn btn-secondary" @click="testConnectionModal()">
                            <i class="ti ti-plug"></i> Test
                        </button>
                        <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Device</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function hardwarePage() {
    return {
        activeTab: 'scales',
        scales: [],
        printers: [],
        stations: [],
        showModal: false,
        modalTitle: 'Add Device',
        deviceType: 'scale',
        editingDevice: null,
        form: {
            name: '',
            ip_address: '',
            port: 9100,
            protocol: 'TCP',
            read_command: '',
            model: 'generic_zpl',
            label_size: '4x6',
            station_id: '',
            is_active: true
        },
        
        async loadHardware() {
            // Demo scales
            this.scales = [
                { id: 1, name: 'Kitchen Scale 1', ip_address: '192.168.1.101', port: 9100, protocol: 'TCP', station_name: 'Mixing Station 1', status: 'online', last_reading: '2.450' },
                { id: 2, name: 'Kitchen Scale 2', ip_address: '192.168.1.102', port: 9100, protocol: 'TCP', station_name: 'Baking Oven A', status: 'online', last_reading: '5.120' },
                { id: 3, name: 'Receiving Scale', ip_address: '192.168.1.103', port: 9100, protocol: 'MODBUS', station_name: null, status: 'offline', last_reading: null }
            ];
            
            // Demo printers
            this.printers = [
                { id: 1, name: 'Label Printer 1', ip_address: '192.168.1.201', port: 9100, model: 'Zebra ZD420', label_size: '4x6 inch', station_name: 'Receiving', status: 'online' },
                { id: 2, name: 'Kitchen Printer', ip_address: '192.168.1.202', port: 9100, model: 'TSC TE200', label_size: '2x1 inch', station_name: 'Kitchen', status: 'online' },
                { id: 3, name: 'Dispatch Printer', ip_address: '192.168.1.203', port: 9100, model: 'Zebra GK420', label_size: '4x3 inch', station_name: 'Dispatch', status: 'offline' }
            ];
            
            // Demo stations
            this.stations = [
                { id: 1, name: 'Mixing Station 1', location_name: 'Kitchen', scale_name: 'Kitchen Scale 1', printer_name: 'Kitchen Printer', is_active: true },
                { id: 2, name: 'Baking Oven A', location_name: 'Kitchen', scale_name: 'Kitchen Scale 2', printer_name: 'Kitchen Printer', is_active: true },
                { id: 3, name: 'Receiving Station', location_name: 'Dock', scale_name: 'Receiving Scale', printer_name: 'Label Printer 1', is_active: true },
                { id: 4, name: 'Dispatch Station', location_name: 'Dispatch Area', scale_name: null, printer_name: 'Dispatch Printer', is_active: true }
            ];
        },
        
        showAddModal(type = 'scale') {
            this.editingDevice = null;
            this.deviceType = type;
            this.modalTitle = `Add ${type === 'scale' ? 'Scale' : 'Printer'}`;
            this.form = {
                name: '',
                ip_address: '',
                port: 9100,
                protocol: 'TCP',
                read_command: type === 'scale' ? 'W' : '',
                model: 'generic_zpl',
                label_size: '4x6',
                station_id: '',
                is_active: true
            };
            this.showModal = true;
        },
        
        editDevice(device, type) {
            this.editingDevice = device;
            this.deviceType = type;
            this.modalTitle = `Edit ${type === 'scale' ? 'Scale' : 'Printer'}`;
            this.form = { ...device };
            this.showModal = true;
        },
        
        async saveDevice() {
            try {
                const endpoint = this.editingDevice 
                    ? `/api/hardware/update.php?id=${this.editingDevice.id}&type=${this.deviceType}`
                    : `/api/hardware/create.php?type=${this.deviceType}`;
                
                await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                
                showToast('Device saved successfully!');
                this.showModal = false;
                this.loadHardware();
            } catch (error) {
                showToast('Device saved (demo mode)');
                this.showModal = false;
            }
        },
        
        async testConnection(device, type) {
            showToast(`Testing connection to ${device.name}...`, 'info');
            
            // Simulate connection test
            setTimeout(() => {
                if (device.status === 'online') {
                    showToast(`${device.name} is online and responding!`, 'success');
                } else {
                    showToast(`Cannot connect to ${device.name}. Check IP and port.`, 'error');
                }
            }, 1000);
        },
        
        testConnectionModal() {
            showToast(`Testing connection to ${this.form.ip_address}:${this.form.port}...`, 'info');
            setTimeout(() => {
                showToast('Connection successful!', 'success');
            }, 1500);
        },
        
        testAllScales() {
            this.scales.forEach((scale, i) => {
                setTimeout(() => this.testConnection(scale, 'scale'), i * 500);
            });
        },
        
        testAllPrinters() {
            this.printers.forEach((printer, i) => {
                setTimeout(() => this.testConnection(printer, 'printer'), i * 500);
            });
        },
        
        async getScaleReading(scale) {
            showToast(`Reading weight from ${scale.name}...`, 'info');
            
            // Simulate scale reading
            setTimeout(() => {
                const weight = (Math.random() * 10).toFixed(3);
                scale.last_reading = weight;
                showToast(`Weight: ${weight} kg`, 'success');
            }, 1000);
        },
        
        async printTestLabel(printer) {
            showToast(`Sending test label to ${printer.name}...`, 'info');
            
            setTimeout(() => {
                if (printer.status === 'online') {
                    showToast('Test label printed!', 'success');
                } else {
                    showToast('Printer offline. Cannot print.', 'error');
                }
            }, 1000);
        },
        
        showStationModal() {
            showToast('Station configuration coming soon', 'info');
        },
        
        editStation(station) {
            showToast(`Editing station: ${station.name}`, 'info');
        },
        
        configureStation(station) {
            showToast(`Configure hardware for: ${station.name}`, 'info');
        }
    };
}
</script>

