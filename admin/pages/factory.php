<?php
/**
 * Real-Time Factory Floor Visualization
 * Gamified, interactive digital twin of the factory
 */
require_once __DIR__ . '/../includes/api.php';
?>

<div x-data="factoryFloor()" x-init="init()" class="factory-container">
    <!-- Top Stats Bar -->
    <div class="factory-stats-bar">
        <div class="stat-pill production">
            <i class="ti ti-flame"></i>
            <span class="label">Production</span>
            <span class="value" x-text="liveStats.productionToday">0</span>
            <span class="unit">units</span>
            <span class="pulse" x-show="flashing.production"></span>
        </div>
        <div class="stat-pill receiving">
            <i class="ti ti-truck"></i>
            <span class="label">Received</span>
            <span class="value" x-text="liveStats.receivedToday">0</span>
            <span class="unit">kg</span>
            <span class="pulse" x-show="flashing.receiving"></span>
        </div>
        <div class="stat-pill dispatch">
            <i class="ti ti-send"></i>
            <span class="label">Dispatched</span>
            <span class="value" x-text="liveStats.dispatchedToday">0</span>
            <span class="unit">units</span>
            <span class="pulse" x-show="flashing.dispatch"></span>
        </div>
        <div class="stat-pill damage">
            <i class="ti ti-alert-triangle"></i>
            <span class="label">Damage</span>
            <span class="value" x-text="liveStats.damageToday">0</span>
            <span class="unit">incidents</span>
            <span class="pulse" x-show="flashing.damage"></span>
        </div>
        <div class="stat-pill active-staff">
            <i class="ti ti-users"></i>
            <span class="label">Active Staff</span>
            <span class="value" x-text="liveStats.activeStaff">0</span>
            <span class="unit">online</span>
        </div>
    </div>
    
    <!-- Floor Selector -->
    <div class="floor-tabs">
        <template x-for="floor in floors" :key="floor.id">
            <button class="floor-tab" 
                    :class="{ active: currentFloor === floor.id }"
                    @click="currentFloor = floor.id">
                <i class="ti ti-building"></i>
                <span x-text="floor.name"></span>
            </button>
        </template>
    </div>
    
    <!-- Factory Floor Plan -->
    <div class="floor-plan-wrapper">
        <div class="floor-plan" :class="'floor-' + currentFloor">
            <!-- Legend -->
            <div class="legend">
                <div class="legend-item"><span class="color-box cold"></span> Cold Storage</div>
                <div class="legend-item"><span class="color-box freezer"></span> Freezer</div>
                <div class="legend-item"><span class="color-box dry"></span> Dry Storage</div>
                <div class="legend-item"><span class="color-box kitchen"></span> Kitchen/Prod</div>
                <div class="legend-item"><span class="color-box staging"></span> Staging</div>
                <div class="legend-item"><span class="color-box dispatch"></span> Dispatch</div>
            </div>
            
            <!-- Ground Floor Layout -->
            <div class="floor-layout" x-show="currentFloor === 1">
                <!-- Receiving Dock -->
                <div class="zone staging receiving-dock" 
                     :class="{ 'has-activity': zones.receiving.active, 'alert': zones.receiving.alert }"
                     @click="selectZone('receiving')"
                     @mouseenter="hoverZone('receiving')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 1/3; grid-row: 1;">
                    <div class="zone-header">
                        <i class="ti ti-truck"></i>
                        <span>Receiving Dock</span>
                    </div>
                    <div class="zone-stats">
                        <span class="counter" x-text="zones.receiving.items + ' items'"></span>
                    </div>
                    <div class="activity-indicator" x-show="zones.receiving.active">
                        <span class="activity-dot"></span>
                        <span x-text="zones.receiving.activity"></span>
                    </div>
                </div>
                
                <!-- QC Area -->
                <div class="zone staging qc-area"
                     :class="{ 'has-activity': zones.qc.active, 'alert': zones.qc.alert }"
                     @click="selectZone('qc')"
                     @mouseenter="hoverZone('qc')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 3; grid-row: 1;">
                    <div class="zone-header">
                        <i class="ti ti-clipboard-check"></i>
                        <span>QC Area</span>
                    </div>
                    <div class="zone-stats">
                        <span class="counter pending" x-text="zones.qc.pending + ' pending'"></span>
                    </div>
                </div>
                
                <!-- Cold Storage -->
                <div class="zone cold cold-storage"
                     :class="{ 'has-activity': zones.coldStorage.active, 'alert': zones.coldStorage.alert }"
                     @click="selectZone('coldStorage')"
                     @mouseenter="hoverZone('coldStorage')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 1; grid-row: 2/4;">
                    <div class="zone-header">
                        <i class="ti ti-snowflake"></i>
                        <span>Cold Storage</span>
                        <span class="temp">4°C</span>
                    </div>
                    <div class="shelves-grid">
                        <template x-for="shelf in zones.coldStorage.shelves" :key="shelf.id">
                            <div class="shelf" 
                                 :class="{ 'full': shelf.fill > 80, 'medium': shelf.fill > 40 && shelf.fill <= 80, 'low': shelf.fill <= 40 }"
                                 :title="shelf.name + ': ' + shelf.fill + '%'"
                                 @click.stop="selectShelf(shelf)">
                                <span class="shelf-label" x-text="shelf.name"></span>
                                <div class="fill-bar"><div class="fill" :style="'height:' + shelf.fill + '%'"></div></div>
                            </div>
                        </template>
                    </div>
                    <div class="zone-stats">
                        <span x-text="zones.coldStorage.items + ' lots'"></span>
                    </div>
                </div>
                
                <!-- Freezer -->
                <div class="zone freezer freezer-room"
                     :class="{ 'has-activity': zones.freezer.active }"
                     @click="selectZone('freezer')"
                     @mouseenter="hoverZone('freezer')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 2; grid-row: 2;">
                    <div class="zone-header">
                        <i class="ti ti-temperature-minus"></i>
                        <span>Freezer</span>
                        <span class="temp">-18°C</span>
                    </div>
                    <div class="shelves-grid small">
                        <template x-for="shelf in zones.freezer.shelves" :key="shelf.id">
                            <div class="shelf" 
                                 :class="{ 'full': shelf.fill > 80 }"
                                 @click.stop="selectShelf(shelf)">
                                <div class="fill-bar"><div class="fill" :style="'height:' + shelf.fill + '%'"></div></div>
                            </div>
                        </template>
                    </div>
                    <div class="zone-stats">
                        <span x-text="zones.freezer.items + ' lots'"></span>
                    </div>
                </div>
                
                <!-- Dry Storage -->
                <div class="zone dry dry-storage"
                     :class="{ 'has-activity': zones.dryStorage.active }"
                     @click="selectZone('dryStorage')"
                     @mouseenter="hoverZone('dryStorage')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 2; grid-row: 3;">
                    <div class="zone-header">
                        <i class="ti ti-box"></i>
                        <span>Dry Storage</span>
                    </div>
                    <div class="shelves-grid">
                        <template x-for="shelf in zones.dryStorage.shelves" :key="shelf.id">
                            <div class="shelf"
                                 :class="{ 'full': shelf.fill > 80, 'medium': shelf.fill > 40 && shelf.fill <= 80 }"
                                 @click.stop="selectShelf(shelf)">
                                <span class="shelf-label" x-text="shelf.name"></span>
                                <div class="fill-bar"><div class="fill" :style="'height:' + shelf.fill + '%'"></div></div>
                            </div>
                        </template>
                    </div>
                    <div class="zone-stats">
                        <span x-text="zones.dryStorage.items + ' lots'"></span>
                    </div>
                </div>
                
                <!-- Kitchen / Production -->
                <div class="zone kitchen production-area"
                     :class="{ 'has-activity': zones.kitchen.active, 'producing': zones.kitchen.producing }"
                     @click="selectZone('kitchen')"
                     @mouseenter="hoverZone('kitchen')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 3; grid-row: 2/4;">
                    <div class="zone-header">
                        <i class="ti ti-chef-hat"></i>
                        <span>Kitchen</span>
                        <span class="badge production-badge" x-show="zones.kitchen.producing">PRODUCING</span>
                    </div>
                    
                    <!-- Workstations -->
                    <div class="workstations">
                        <template x-for="station in zones.kitchen.stations" :key="station.id">
                            <div class="workstation"
                                 :class="{ 'active': station.active, 'idle': !station.active }"
                                 @click.stop="selectStation(station)">
                                <i class="ti" :class="station.icon"></i>
                                <span class="station-name" x-text="station.name"></span>
                                <span class="station-status" x-text="station.status"></span>
                                <div class="progress-ring" x-show="station.active">
                                    <svg viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15" fill="none" stroke="#eee" stroke-width="3"/>
                                        <circle cx="18" cy="18" r="15" fill="none" stroke="#4CAF50" stroke-width="3"
                                                :stroke-dasharray="station.progress + ', 100"
                                                transform="rotate(-90 18 18)"/>
                                    </svg>
                                    <span class="progress-text" x-text="station.progress + '%'"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                    
                    <!-- Production Counter -->
                    <div class="production-counter" x-show="zones.kitchen.producing">
                        <div class="counter-item">
                            <span class="counter-value" x-text="zones.kitchen.batchProgress"></span>
                            <span class="counter-label">Batch Progress</span>
                        </div>
                        <div class="counter-item output">
                            <span class="counter-value animated" x-text="zones.kitchen.unitsProduced"></span>
                            <span class="counter-label">Units Today</span>
                        </div>
                    </div>
                </div>
                
                <!-- Dispatch Area -->
                <div class="zone dispatch dispatch-area"
                     :class="{ 'has-activity': zones.dispatch.active }"
                     @click="selectZone('dispatch')"
                     @mouseenter="hoverZone('dispatch')"
                     @mouseleave="hoverZone(null)"
                     style="grid-column: 1/4; grid-row: 4;">
                    <div class="zone-header">
                        <i class="ti ti-send"></i>
                        <span>Dispatch Area</span>
                    </div>
                    <div class="dispatch-lanes">
                        <template x-for="lane in zones.dispatch.lanes" :key="lane.id">
                            <div class="dispatch-lane"
                                 :class="{ 'ready': lane.status === 'ready', 'loading': lane.status === 'loading' }">
                                <span class="lane-name" x-text="lane.name"></span>
                                <span class="lane-orders" x-text="lane.orders + ' orders'"></span>
                                <div class="lane-status" x-text="lane.status"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Info Panel (appears on hover/click) -->
        <div class="info-panel" :class="{ visible: selectedZone || hoveredZone }">
            <div class="info-panel-content" x-show="selectedZone || hoveredZone">
                <div class="info-header">
                    <h3 x-text="(selectedZone || hoveredZone)?.name"></h3>
                    <button class="btn-icon" @click="selectedZone = null" x-show="selectedZone">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
                
                <div class="info-body">
                    <!-- Quick Stats -->
                    <div class="info-stats">
                        <div class="info-stat">
                            <span class="label">Total Lots</span>
                            <span class="value" x-text="(selectedZone || hoveredZone)?.items || 0"></span>
                        </div>
                        <div class="info-stat">
                            <span class="label">Capacity</span>
                            <span class="value" x-text="((selectedZone || hoveredZone)?.capacity || 0) + '%'"></span>
                        </div>
                        <div class="info-stat" x-show="(selectedZone || hoveredZone)?.temp">
                            <span class="label">Temperature</span>
                            <span class="value" x-text="(selectedZone || hoveredZone)?.temp"></span>
                        </div>
                    </div>
                    
                    <!-- Categories -->
                    <div class="info-section">
                        <h4>Categories Stored</h4>
                        <div class="category-tags">
                            <template x-for="cat in (selectedZone || hoveredZone)?.categories || []" :key="cat">
                                <span class="category-tag" x-text="cat"></span>
                            </template>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="info-section">
                        <h4>Recent Activity</h4>
                        <div class="activity-list">
                            <template x-for="act in (selectedZone || hoveredZone)?.recentActivity || []" :key="act.id">
                                <div class="activity-item">
                                    <i class="ti" :class="act.icon"></i>
                                    <div class="activity-text">
                                        <span x-text="act.description"></span>
                                        <small x-text="act.time"></small>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Live Events Feed -->
    <div class="events-feed">
        <div class="events-header">
            <h4><i class="ti ti-bolt"></i> Live Events</h4>
            <span class="event-count" x-text="events.length + ' events'"></span>
        </div>
        <div class="events-list">
            <template x-for="event in events.slice(0, 8)" :key="event.id">
                <div class="event-item" :class="event.type" x-transition>
                    <div class="event-icon">
                        <i class="ti" :class="event.icon"></i>
                    </div>
                    <div class="event-content">
                        <span class="event-title" x-text="event.title"></span>
                        <span class="event-detail" x-text="event.detail"></span>
                    </div>
                    <span class="event-time" x-text="event.time"></span>
                </div>
            </template>
        </div>
    </div>
</div>

<style>
/* Factory Floor Visualization Styles */
.factory-container {
    display: grid;
    grid-template-rows: auto auto 1fr auto;
    gap: var(--space-md);
    height: calc(100vh - 140px);
    overflow: hidden;
}

/* Stats Bar */
.factory-stats-bar {
    display: flex;
    gap: var(--space-md);
    padding: var(--space-sm);
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    border-radius: var(--radius-lg);
    overflow-x: auto;
}

.stat-pill {
    display: flex;
    align-items: center;
    gap: var(--space-sm);
    padding: var(--space-sm) var(--space-md);
    background: rgba(255,255,255,0.1);
    border-radius: var(--radius-md);
    color: white;
    position: relative;
    min-width: fit-content;
}

.stat-pill i { font-size: 1.25rem; }
.stat-pill .label { font-size: 0.75rem; opacity: 0.7; }
.stat-pill .value { font-size: 1.5rem; font-weight: 700; font-family: 'JetBrains Mono', monospace; }
.stat-pill .unit { font-size: 0.7rem; opacity: 0.6; }

.stat-pill.production { border-left: 3px solid #FF6B6B; }
.stat-pill.receiving { border-left: 3px solid #4ECDC4; }
.stat-pill.dispatch { border-left: 3px solid #45B7D1; }
.stat-pill.damage { border-left: 3px solid #F7DC6F; }
.stat-pill.active-staff { border-left: 3px solid #BB8FCE; }

.stat-pill .pulse {
    position: absolute;
    top: 50%;
    right: 8px;
    transform: translateY(-50%);
    width: 8px;
    height: 8px;
    background: #4CAF50;
    border-radius: 50%;
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0%, 100% { transform: translateY(-50%) scale(1); opacity: 1; }
    50% { transform: translateY(-50%) scale(1.5); opacity: 0.5; }
}

/* Floor Tabs */
.floor-tabs {
    display: flex;
    gap: var(--space-sm);
}

.floor-tab {
    display: flex;
    align-items: center;
    gap: var(--space-xs);
    padding: var(--space-sm) var(--space-md);
    background: var(--bg-card);
    border: 2px solid var(--border);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: all 0.2s;
}

.floor-tab:hover { border-color: var(--primary); }
.floor-tab.active { 
    background: var(--primary); 
    color: white; 
    border-color: var(--primary);
}

/* Floor Plan */
.floor-plan-wrapper {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: var(--space-md);
    overflow: hidden;
}

.floor-plan {
    background: linear-gradient(180deg, #0f0f1a 0%, #1a1a2e 100%);
    border-radius: var(--radius-lg);
    padding: var(--space-lg);
    position: relative;
    overflow: auto;
}

.legend {
    position: absolute;
    top: var(--space-md);
    right: var(--space-md);
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-sm);
    background: rgba(0,0,0,0.5);
    padding: var(--space-sm);
    border-radius: var(--radius-sm);
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.7rem;
    color: rgba(255,255,255,0.7);
}

.color-box {
    width: 12px;
    height: 12px;
    border-radius: 2px;
}

.color-box.cold { background: #4ECDC4; }
.color-box.freezer { background: #74b9ff; }
.color-box.dry { background: #fdcb6e; }
.color-box.kitchen { background: #e17055; }
.color-box.staging { background: #a29bfe; }
.color-box.dispatch { background: #55efc4; }

/* Floor Layout Grid */
.floor-layout {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    grid-template-rows: auto auto auto auto;
    gap: var(--space-md);
    min-height: 500px;
}

/* Zone Styles */
.zone {
    background: rgba(255,255,255,0.05);
    border: 2px solid rgba(255,255,255,0.1);
    border-radius: var(--radius-md);
    padding: var(--space-md);
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.zone:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}

.zone.has-activity {
    border-color: rgba(76, 175, 80, 0.5);
    box-shadow: 0 0 20px rgba(76, 175, 80, 0.2);
}

.zone.alert {
    animation: alertPulse 1s infinite;
}

@keyframes alertPulse {
    0%, 100% { border-color: rgba(244, 67, 54, 0.5); box-shadow: 0 0 20px rgba(244, 67, 54, 0.2); }
    50% { border-color: rgba(244, 67, 54, 1); box-shadow: 0 0 30px rgba(244, 67, 54, 0.4); }
}

.zone.cold { background: linear-gradient(135deg, rgba(78, 205, 196, 0.2) 0%, rgba(78, 205, 196, 0.05) 100%); border-color: rgba(78, 205, 196, 0.3); }
.zone.freezer { background: linear-gradient(135deg, rgba(116, 185, 255, 0.2) 0%, rgba(116, 185, 255, 0.05) 100%); border-color: rgba(116, 185, 255, 0.3); }
.zone.dry { background: linear-gradient(135deg, rgba(253, 203, 110, 0.2) 0%, rgba(253, 203, 110, 0.05) 100%); border-color: rgba(253, 203, 110, 0.3); }
.zone.kitchen { background: linear-gradient(135deg, rgba(225, 112, 85, 0.2) 0%, rgba(225, 112, 85, 0.05) 100%); border-color: rgba(225, 112, 85, 0.3); }
.zone.staging { background: linear-gradient(135deg, rgba(162, 155, 254, 0.2) 0%, rgba(162, 155, 254, 0.05) 100%); border-color: rgba(162, 155, 254, 0.3); }
.zone.dispatch { background: linear-gradient(135deg, rgba(85, 239, 196, 0.2) 0%, rgba(85, 239, 196, 0.05) 100%); border-color: rgba(85, 239, 196, 0.3); }

.zone.producing {
    animation: producing 2s ease-in-out infinite;
}

@keyframes producing {
    0%, 100% { box-shadow: 0 0 20px rgba(225, 112, 85, 0.3); }
    50% { box-shadow: 0 0 40px rgba(225, 112, 85, 0.5); }
}

.zone-header {
    display: flex;
    align-items: center;
    gap: var(--space-sm);
    color: white;
    font-weight: 600;
    margin-bottom: var(--space-sm);
}

.zone-header i { font-size: 1.25rem; }
.zone-header .temp {
    margin-left: auto;
    font-size: 0.8rem;
    background: rgba(0,0,0,0.3);
    padding: 2px 8px;
    border-radius: 12px;
}

.zone-stats {
    color: rgba(255,255,255,0.7);
    font-size: 0.85rem;
}

.zone-stats .counter {
    font-family: 'JetBrains Mono', monospace;
    font-weight: 600;
}

.zone-stats .counter.pending { color: #F7DC6F; }

/* Shelves Grid */
.shelves-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 6px;
    margin: var(--space-sm) 0;
}

.shelves-grid.small {
    grid-template-columns: repeat(3, 1fr);
}

.shelf {
    background: rgba(255,255,255,0.1);
    border-radius: 4px;
    padding: 4px;
    min-height: 40px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    transition: all 0.2s;
    position: relative;
}

.shelf:hover {
    background: rgba(255,255,255,0.2);
    transform: scale(1.05);
}

.shelf.full { border: 1px solid #FF6B6B; }
.shelf.medium { border: 1px solid #F7DC6F; }
.shelf.low { border: 1px solid #4CAF50; }

.shelf-label {
    font-size: 0.6rem;
    color: rgba(255,255,255,0.5);
    position: absolute;
    top: 2px;
}

.fill-bar {
    width: 100%;
    height: 20px;
    background: rgba(0,0,0,0.3);
    border-radius: 2px;
    overflow: hidden;
    position: relative;
}

.fill-bar .fill {
    position: absolute;
    bottom: 0;
    width: 100%;
    background: linear-gradient(to top, #4CAF50, #81C784);
    transition: height 0.5s ease;
}

.shelf.full .fill-bar .fill { background: linear-gradient(to top, #FF6B6B, #FF8E8E); }
.shelf.medium .fill-bar .fill { background: linear-gradient(to top, #F7DC6F, #F9E79F); }

/* Activity Indicator */
.activity-indicator {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: #4CAF50;
    margin-top: var(--space-sm);
}

.activity-dot {
    width: 6px;
    height: 6px;
    background: #4CAF50;
    border-radius: 50%;
    animation: blink 1s infinite;
}

@keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}

/* Workstations */
.workstations {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: var(--space-sm);
    margin: var(--space-md) 0;
}

.workstation {
    background: rgba(0,0,0,0.3);
    border-radius: var(--radius-sm);
    padding: var(--space-sm);
    text-align: center;
    position: relative;
    border: 1px solid transparent;
}

.workstation.active {
    border-color: #4CAF50;
    background: rgba(76, 175, 80, 0.1);
}

.workstation.idle {
    opacity: 0.5;
}

.workstation i { font-size: 1.5rem; color: white; }
.station-name { display: block; font-size: 0.7rem; color: white; margin-top: 4px; }
.station-status { display: block; font-size: 0.65rem; color: rgba(255,255,255,0.5); }

.progress-ring {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 36px;
    height: 36px;
}

.progress-ring svg { width: 100%; height: 100%; }
.progress-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 0.5rem;
    color: white;
}

.production-badge {
    background: #FF6B6B;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.6rem;
    animation: pulse 1s infinite;
}

/* Production Counter */
.production-counter {
    display: flex;
    justify-content: space-around;
    margin-top: var(--space-md);
    padding-top: var(--space-md);
    border-top: 1px solid rgba(255,255,255,0.1);
}

.counter-item {
    text-align: center;
}

.counter-value {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    font-family: 'JetBrains Mono', monospace;
}

.counter-value.animated {
    animation: countUp 0.3s ease;
}

@keyframes countUp {
    from { transform: translateY(10px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.counter-label {
    font-size: 0.7rem;
    color: rgba(255,255,255,0.6);
}

.counter-item.output .counter-value { color: #4CAF50; }

/* Dispatch Lanes */
.dispatch-lanes {
    display: flex;
    gap: var(--space-md);
    margin-top: var(--space-sm);
}

.dispatch-lane {
    flex: 1;
    background: rgba(0,0,0,0.3);
    border-radius: var(--radius-sm);
    padding: var(--space-sm);
    text-align: center;
    border: 1px solid transparent;
}

.dispatch-lane.ready { border-color: #4CAF50; }
.dispatch-lane.loading { border-color: #F7DC6F; animation: pulse 1s infinite; }

.lane-name { display: block; color: white; font-weight: 600; }
.lane-orders { display: block; font-size: 0.8rem; color: rgba(255,255,255,0.7); }
.lane-status { font-size: 0.7rem; color: #4CAF50; text-transform: uppercase; margin-top: 4px; }
.dispatch-lane.loading .lane-status { color: #F7DC6F; }

/* Info Panel */
.info-panel {
    background: var(--bg-card);
    border-radius: var(--radius-lg);
    padding: var(--space-lg);
    opacity: 0;
    transform: translateX(20px);
    transition: all 0.3s ease;
    overflow-y: auto;
}

.info-panel.visible {
    opacity: 1;
    transform: translateX(0);
}

.info-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-md);
}

.info-header h3 { margin: 0; }

.info-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--space-sm);
    margin-bottom: var(--space-md);
}

.info-stat {
    background: var(--bg);
    padding: var(--space-sm);
    border-radius: var(--radius-sm);
    text-align: center;
}

.info-stat .label { display: block; font-size: 0.7rem; color: var(--text-muted); }
.info-stat .value { display: block; font-size: 1.25rem; font-weight: 700; color: var(--primary); }

.info-section { margin-bottom: var(--space-md); }
.info-section h4 { font-size: 0.85rem; margin-bottom: var(--space-sm); color: var(--text-muted); }

.category-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

.category-tag {
    background: var(--primary);
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.7rem;
}

.activity-list { display: flex; flex-direction: column; gap: 8px; }
.activity-item {
    display: flex;
    align-items: center;
    gap: var(--space-sm);
    padding: var(--space-xs);
    background: var(--bg);
    border-radius: var(--radius-sm);
}

.activity-item i { color: var(--primary); }
.activity-text { flex: 1; }
.activity-text span { display: block; font-size: 0.8rem; }
.activity-text small { color: var(--text-muted); font-size: 0.7rem; }

/* Events Feed */
.events-feed {
    background: var(--bg-card);
    border-radius: var(--radius-lg);
    padding: var(--space-md);
    max-height: 200px;
    overflow-y: auto;
}

.events-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-sm);
}

.events-header h4 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: var(--space-xs);
}

.events-header h4 i { color: var(--primary); }
.event-count { font-size: 0.75rem; color: var(--text-muted); }

.events-list {
    display: flex;
    gap: var(--space-sm);
    overflow-x: auto;
    padding-bottom: var(--space-xs);
}

.event-item {
    display: flex;
    align-items: center;
    gap: var(--space-sm);
    padding: var(--space-sm) var(--space-md);
    background: var(--bg);
    border-radius: var(--radius-md);
    min-width: 250px;
    border-left: 3px solid var(--primary);
}

.event-item.production { border-left-color: #FF6B6B; }
.event-item.receiving { border-left-color: #4ECDC4; }
.event-item.dispatch { border-left-color: #55efc4; }
.event-item.damage { border-left-color: #F7DC6F; }
.event-item.alert { border-left-color: #e74c3c; background: rgba(231, 76, 60, 0.1); }

.event-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.event-item.production .event-icon { background: #FF6B6B; }
.event-item.receiving .event-icon { background: #4ECDC4; }
.event-item.dispatch .event-icon { background: #55efc4; }
.event-item.damage .event-icon { background: #F7DC6F; color: #333; }
.event-item.alert .event-icon { background: #e74c3c; }

.event-content { flex: 1; }
.event-title { display: block; font-weight: 600; font-size: 0.85rem; }
.event-detail { display: block; font-size: 0.75rem; color: var(--text-muted); }
.event-time { font-size: 0.7rem; color: var(--text-muted); white-space: nowrap; }

/* Responsive */
@media (max-width: 1200px) {
    .floor-plan-wrapper {
        grid-template-columns: 1fr;
    }
    .info-panel {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        max-height: 50vh;
        transform: translateY(100%);
    }
    .info-panel.visible {
        transform: translateY(0);
    }
}
</style>

<script>
function factoryFloor() {
    return {
        currentFloor: 1,
        floors: [
            { id: 1, name: 'Ground Floor' },
            { id: 2, name: 'Mezzanine' }
        ],
        
        liveStats: {
            productionToday: 0,
            receivedToday: 0,
            dispatchedToday: 0,
            damageToday: 0,
            activeStaff: 0
        },
        
        flashing: {
            production: false,
            receiving: false,
            dispatch: false,
            damage: false
        },
        
        zones: {
            receiving: {
                name: 'Receiving Dock',
                items: 12,
                active: true,
                alert: false,
                activity: 'Unloading delivery',
                capacity: 45,
                categories: ['Raw Materials', 'Packaging'],
                recentActivity: [
                    { id: 1, icon: 'ti-truck', description: 'Delivery from Supplier A', time: '2 min ago' },
                    { id: 2, icon: 'ti-package', description: '50kg flour received', time: '5 min ago' }
                ]
            },
            qc: {
                name: 'QC Area',
                items: 5,
                pending: 3,
                active: false,
                alert: false,
                capacity: 60,
                categories: ['Pending Inspection'],
                recentActivity: []
            },
            coldStorage: {
                name: 'Cold Storage',
                items: 45,
                active: false,
                alert: false,
                temp: '4°C',
                capacity: 72,
                categories: ['Dairy', 'Fresh Produce', 'Butter'],
                shelves: [
                    { id: 'A1', name: 'A1', fill: 85 },
                    { id: 'A2', name: 'A2', fill: 60 },
                    { id: 'A3', name: 'A3', fill: 45 },
                    { id: 'A4', name: 'A4', fill: 90 },
                    { id: 'B1', name: 'B1', fill: 30 },
                    { id: 'B2', name: 'B2', fill: 55 },
                    { id: 'B3', name: 'B3', fill: 70 },
                    { id: 'B4', name: 'B4', fill: 25 }
                ],
                recentActivity: [
                    { id: 1, icon: 'ti-arrow-down', description: 'Butter putaway - Shelf A4', time: '10 min ago' }
                ]
            },
            freezer: {
                name: 'Freezer',
                items: 18,
                active: false,
                temp: '-18°C',
                capacity: 55,
                categories: ['Frozen Dough', 'Ice Cream Base'],
                shelves: [
                    { id: 'F1', name: 'F1', fill: 70 },
                    { id: 'F2', name: 'F2', fill: 40 },
                    { id: 'F3', name: 'F3', fill: 55 }
                ],
                recentActivity: []
            },
            dryStorage: {
                name: 'Dry Storage',
                items: 68,
                active: false,
                capacity: 65,
                categories: ['Flour', 'Sugar', 'Dry Ingredients'],
                shelves: [
                    { id: 'D1', name: 'D1', fill: 80 },
                    { id: 'D2', name: 'D2', fill: 55 },
                    { id: 'D3', name: 'D3', fill: 70 },
                    { id: 'D4', name: 'D4', fill: 45 }
                ],
                recentActivity: []
            },
            kitchen: {
                name: 'Kitchen / Production',
                items: 8,
                active: true,
                producing: true,
                capacity: 80,
                batchProgress: '65%',
                unitsProduced: 127,
                categories: ['Production Area'],
                stations: [
                    { id: 1, name: 'Mixer 1', icon: 'ti-propeller', status: 'Mixing', active: true, progress: 75 },
                    { id: 2, name: 'Oven A', icon: 'ti-flame', status: 'Baking', active: true, progress: 45 },
                    { id: 3, name: 'Oven B', icon: 'ti-flame', status: 'Idle', active: false, progress: 0 },
                    { id: 4, name: 'Packing', icon: 'ti-package', status: 'Ready', active: false, progress: 0 }
                ],
                recentActivity: [
                    { id: 1, icon: 'ti-check', description: 'Batch #301 completed', time: '15 min ago' },
                    { id: 2, icon: 'ti-player-play', description: 'Batch #302 started', time: '10 min ago' }
                ]
            },
            dispatch: {
                name: 'Dispatch Area',
                items: 35,
                active: true,
                capacity: 50,
                categories: ['Finished Goods', 'Ready to Ship'],
                lanes: [
                    { id: 1, name: 'Lane 1', orders: 12, status: 'loading' },
                    { id: 2, name: 'Lane 2', orders: 8, status: 'ready' },
                    { id: 3, name: 'Lane 3', orders: 0, status: 'empty' }
                ],
                recentActivity: [
                    { id: 1, icon: 'ti-truck', description: 'Order #1234 dispatched', time: '5 min ago' }
                ]
            }
        },
        
        events: [],
        selectedZone: null,
        hoveredZone: null,
        
        init() {
            // Initialize live stats
            this.liveStats = {
                productionToday: 127,
                receivedToday: 450,
                dispatchedToday: 89,
                damageToday: 2,
                activeStaff: 8
            };
            
            // Initialize events
            this.events = [
                { id: 1, type: 'production', icon: 'ti-check', title: 'Batch Completed', detail: 'White Bread #302 - 50 units', time: '2 min ago' },
                { id: 2, type: 'receiving', icon: 'ti-truck', title: 'Delivery Arrived', detail: 'Supplier A - 150kg flour', time: '5 min ago' },
                { id: 3, type: 'dispatch', icon: 'ti-send', title: 'Order Shipped', detail: 'Order #1234 - 25 items', time: '8 min ago' },
                { id: 4, type: 'production', icon: 'ti-player-play', title: 'Batch Started', detail: 'Croissant #105', time: '12 min ago' },
                { id: 5, type: 'alert', icon: 'ti-alert-triangle', title: 'Low Stock Alert', detail: 'Butter below reorder point', time: '15 min ago' }
            ];
            
            // Start live updates
            this.startLiveUpdates();
        },
        
        startLiveUpdates() {
            // Simulate live updates every 5 seconds
            setInterval(() => {
                this.simulateActivity();
            }, 5000);
            
            // Simulate production counter updates
            setInterval(() => {
                if (this.zones.kitchen.producing) {
                    this.zones.kitchen.unitsProduced++;
                    this.liveStats.productionToday++;
                    this.flashStat('production');
                }
            }, 8000);
        },
        
        simulateActivity() {
            // Randomly update station progress
            this.zones.kitchen.stations.forEach(station => {
                if (station.active) {
                    station.progress = Math.min(100, station.progress + Math.random() * 10);
                    if (station.progress >= 100) {
                        station.progress = 0;
                    }
                }
            });
            
            // Random events
            if (Math.random() > 0.7) {
                const eventTypes = [
                    { type: 'production', icon: 'ti-check', title: 'Step Complete', detail: 'Mixing completed' },
                    { type: 'receiving', icon: 'ti-barcode', title: 'Item Scanned', detail: 'Lot OF01202401150008' },
                    { type: 'dispatch', icon: 'ti-package', title: 'Order Packed', detail: 'Order #' + Math.floor(Math.random() * 1000) }
                ];
                const newEvent = eventTypes[Math.floor(Math.random() * eventTypes.length)];
                newEvent.id = Date.now();
                newEvent.time = 'Just now';
                this.events.unshift(newEvent);
                if (this.events.length > 20) this.events.pop();
            }
        },
        
        flashStat(stat) {
            this.flashing[stat] = true;
            setTimeout(() => { this.flashing[stat] = false; }, 1000);
        },
        
        selectZone(zoneId) {
            this.selectedZone = this.zones[zoneId];
        },
        
        hoverZone(zoneId) {
            if (!this.selectedZone) {
                this.hoveredZone = zoneId ? this.zones[zoneId] : null;
            }
        },
        
        selectShelf(shelf) {
            showToast(`Shelf ${shelf.name}: ${shelf.fill}% capacity`);
        },
        
        selectStation(station) {
            showToast(`${station.name}: ${station.status}`);
        }
    };
}
</script>

