<aside class="sidebar">
    <div class="sidebar-header">
        <span class="logo">🍞</span>
        <h1>OvenFresh</h1>
    </div>
    
    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-title">Overview</span>
            <a href="index.php?page=dashboard" class="nav-item <?= $page === 'dashboard' ? 'active' : '' ?>">
                <i class="ti ti-dashboard"></i>
                <span>Dashboard</span>
            </a>
            <a href="index.php?page=factory" class="nav-item <?= $page === 'factory' ? 'active' : '' ?>">
                <i class="ti ti-building-factory-2"></i>
                <span>Factory Floor</span>
                <span class="badge" style="background:#4CAF50;">LIVE</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">Master Data</span>
            <a href="index.php?page=brands" class="nav-item <?= $page === 'brands' ? 'active' : '' ?>">
                <i class="ti ti-building-factory"></i>
                <span>Brands</span>
            </a>
            <a href="index.php?page=categories" class="nav-item <?= $page === 'categories' ? 'active' : '' ?>">
                <i class="ti ti-category"></i>
                <span>Categories</span>
            </a>
            <a href="index.php?page=items" class="nav-item <?= $page === 'items' ? 'active' : '' ?>">
                <i class="ti ti-box"></i>
                <span>Catalogue</span>
            </a>
            <a href="index.php?page=locations" class="nav-item <?= $page === 'locations' ? 'active' : '' ?>">
                <i class="ti ti-map-pin"></i>
                <span>Locations</span>
            </a>
            <a href="index.php?page=recipes" class="nav-item <?= $page === 'recipes' ? 'active' : '' ?>">
                <i class="ti ti-chef-hat"></i>
                <span>Recipes</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">Operations</span>
            <a href="index.php?page=production" class="nav-item <?= $page === 'production' ? 'active' : '' ?>">
                <i class="ti ti-timeline"></i>
                <span>Production</span>
                <span class="badge" x-text="stats.activeOrders || 0" x-show="stats.activeOrders"></span>
            </a>
            <a href="index.php?page=damage" class="nav-item <?= $page === 'damage' ? 'active' : '' ?>">
                <i class="ti ti-alert-triangle"></i>
                <span>Damage</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">Reports & Analytics</span>
            <a href="index.php?page=reports" class="nav-item <?= $page === 'reports' ? 'active' : '' ?>">
                <i class="ti ti-chart-bar"></i>
                <span>Reports</span>
            </a>
            <a href="index.php?page=audit" class="nav-item <?= $page === 'audit' ? 'active' : '' ?>">
                <i class="ti ti-clipboard-check"></i>
                <span>Audit</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">System</span>
            <a href="index.php?page=users" class="nav-item <?= $page === 'users' ? 'active' : '' ?>">
                <i class="ti ti-users"></i>
                <span>Users</span>
            </a>
            <a href="index.php?page=hardware" class="nav-item <?= $page === 'hardware' ? 'active' : '' ?>">
                <i class="ti ti-device-desktop"></i>
                <span>Hardware</span>
            </a>
            <a href="index.php?page=settings" class="nav-item <?= $page === 'settings' ? 'active' : '' ?>">
                <i class="ti ti-settings"></i>
                <span>Settings</span>
            </a>
        </div>
    </nav>
</aside>

