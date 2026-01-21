# OvenFresh MMS Admin Dashboard

A lightweight, LAMP-compatible admin dashboard for managing the OvenFresh Manufacturing Management System.

## Tech Stack

- **PHP 7.4+** - Server-side rendering
- **Alpine.js** (14KB) - Reactive UI components
- **Chart.js** - Data visualizations
- **Tabler Icons** - Icon set
- **Custom CSS** - No heavy frameworks

## Features

### Master Data Management
- **Brands** - Manage brand entities
- **Categories** - Organize items with location rules
- **Items/Catalogue** - Full product catalog (RM, SFG, FG, Packaging)
- **Locations** - Hierarchical warehouse structure (Rooms, Shelves, Bins)
- **Recipes** - Production formulas with ingredients and tolerances

### Operations
- **Production** - Create and track production orders
- **Damage** - Report wastage, spills, quality issues, expired items

### Reports & Analytics
- **Stock Status** - Real-time inventory levels
- **Movement Reports** - Track all inventory movements
- **Expiry Reports** - Monitor expiring lots
- **Actual vs Ideal** - Production variance analysis
- **Consumption Reports** - Ingredient usage trends

### Audit & Compliance
- **Inventory Ledger** - Complete append-only audit trail
- **Lot Traceability** - Track lots from source to consumption
- **Stock Take** - Physical inventory counts
- **Manual Adjustments** - Documented corrections

### System Administration
- **User Management** - Role-based access control
- **Hardware Management** - Configure IP scales and printers
- **Settings** - System configuration

## Installation

1. Copy the `admin` folder to your LAMP server:
   ```bash
   cp -r admin /var/www/html/ovenfresh/admin
   ```

2. Ensure PHP has required extensions:
   - curl
   - json
   - session

3. Configure your web server to allow `.htaccess` overrides:
   ```apache
   <Directory /var/www/html/ovenfresh/admin>
       AllowOverride All
   </Directory>
   ```

4. Set proper permissions:
   ```bash
   chmod -R 755 /var/www/html/ovenfresh/admin
   ```

5. Update API URL in `includes/api.php` if needed:
   ```php
   function getApiUrl() {
       return $_ENV['API_URL'] ?? 'http://localhost:8080';
   }
   ```

## Configuration

### API Connection
The dashboard connects to the PHP REST API. Configure the API URL:
- Via environment variable: `API_URL`
- Or edit `includes/api.php`

### Session Settings
Configure session timeout in `Settings > General`.

### Hardware Integration
Configure scales and printers via `Hardware` page:
- IP address and port
- Protocol (TCP, Modbus, HTTP)
- Label templates (ZPL)

## Usage

### Login
Access the dashboard at `/admin/login.php`. 
Requires `admin` or `supervisor` role.

### Navigation
- Left sidebar: Main navigation
- Top header: Search, notifications, user menu
- Each page: Filters, tables, modals

### Keyboard Shortcuts
- `Ctrl/Cmd + K`: Global search
- `Escape`: Close modals

## File Structure

```
admin/
├── index.php           # Main entry point
├── login.php           # Login page
├── logout.php          # Session logout
├── .htaccess           # Apache configuration
├── assets/
│   ├── css/
│   │   └── style.css   # All styles
│   └── js/
│       └── app.js      # Alpine.js app + Chart.js helpers
├── includes/
│   ├── sidebar.php     # Navigation sidebar
│   ├── header.php      # Top header
│   └── api.php         # API helper functions
├── pages/
│   ├── dashboard.php   # Home dashboard
│   ├── brands.php      # Brand management
│   ├── categories.php  # Category management
│   ├── items.php       # Item catalog
│   ├── locations.php   # Location hierarchy
│   ├── recipes.php     # Recipe management
│   ├── production.php  # Production orders
│   ├── damage.php      # Damage reporting
│   ├── reports.php     # Reports & analytics
│   ├── audit.php       # Audit trail
│   ├── users.php       # User management
│   ├── hardware.php    # Hardware config
│   └── settings.php    # System settings
└── api/                # Local API endpoints
    ├── dashboard/
    ├── brands/
    ├── categories/
    ├── locations/
    ├── items/
    └── recipes/
```

## Role Permissions

| Role | Dashboard | Masters | GRN | QC | Picking | Production | Reports | Users |
|------|-----------|---------|-----|----|---------| -----------|---------|-------|
| Admin | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Supervisor | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | - |
| Receiver | - | - | ✓ | - | - | - | - | - |
| QC Inspector | - | - | View | ✓ | - | - | - | - |
| Picker | - | - | - | - | ✓ | - | - | - |
| Chef | - | - | - | - | - | ✓ | - | - |

## Customization

### Theming
Edit CSS variables in `assets/css/style.css`:
```css
:root {
    --primary: #D84315;
    --primary-dark: #BF360C;
    --sidebar-bg: #2D2D2D;
    /* ... */
}
```

### Adding Pages
1. Create `pages/newpage.php`
2. Add to `$validPages` in `index.php`
3. Add navigation link in `includes/sidebar.php`

### Custom Charts
Use Chart.js helpers in `app.js`:
```javascript
createLineChart('canvasId', labels, data, 'Label');
createBarChart('canvasId', labels, data, 'Label');
createDoughnutChart('canvasId', labels, data, colors);
```

## Browser Support

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## License

Proprietary - OvenFresh Bakery

