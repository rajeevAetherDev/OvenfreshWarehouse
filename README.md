# OvenFresh MMS - Factory Bakery/Restaurant ERP API

A PHP 7.4 REST API for factory-grade bakery/restaurant ERP with WMS (Warehouse Management System) and Production modules.

## Features

- **Strict Audit-Grade Inventory**: Append-only ledger for all stock movements
- **Lot/Batch Traceability**: Full upstream and downstream tracing
- **Production Dispensing Integration**: Android app integration via REST APIs
- **QC Integration**: Quality control with pass/fail/hold status
- **Location Rules**: Configurable storage rules by category/item
- **JWT Authentication**: Secure API access with role-based permissions

## Requirements

- PHP 7.4+
- MySQL 8.0+
- Apache (with mod_rewrite) or Nginx
- PDO extension
- JSON extension

## Installation

### 1. Clone/Copy the project

```bash
cd /path/to/your/project
```

### 2. Configure Environment

```bash
cp env.example .env
# Edit .env with your database credentials and JWT secret
```

Required environment variables:
```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ovenfresh_mms
DB_USERNAME=root
DB_PASSWORD=your_password
JWT_SECRET=your-super-secret-jwt-key-min-32-chars
```

### 3. Create Database and Run Migrations

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE ovenfresh_mms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations
mysql -u root -p ovenfresh_mms < migrations/001_initial_schema.sql
mysql -u root -p ovenfresh_mms < migrations/002_seed_data.sql
```

### 4. Configure Web Server

#### Apache
Ensure `mod_rewrite` is enabled. The `.htaccess` files are included.

#### Nginx
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /path/to/ovenfresh-mms/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 5. Start Development Server (Optional)

```bash
php -S localhost:8080 -t public
```

## Default Users

After running seed data, these users are available:

| Username | Password | Role |
|----------|----------|------|
| admin | password | admin |
| supervisor1 | password | supervisor |
| operator1 | password | operator |

## API Reference

Base URL: `http://localhost:8080/v1`

### Authentication

#### Login
```bash
curl -X POST http://localhost:8080/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "password"}'
```

Response:
```json
{
  "success": true,
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "expires_in": 86400,
  "user": {"id": 1, "username": "admin", "name": "System Administrator", "role": "admin"}
}
```

Use the token in subsequent requests:
```bash
-H "Authorization: Bearer YOUR_TOKEN"
```

#### Get Current User
```bash
curl http://localhost:8080/v1/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

### Master Data

#### Get Location Tree
```bash
curl http://localhost:8080/v1/locations/tree \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Get Items
```bash
# All items
curl http://localhost:8080/v1/items \
  -H "Authorization: Bearer YOUR_TOKEN"

# Filter by type
curl "http://localhost:8080/v1/items?type=RM" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Search
curl "http://localhost:8080/v1/items?search=flour" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Get Categories
```bash
curl http://localhost:8080/v1/categories \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Get Recipes
```bash
curl http://localhost:8080/v1/recipes \
  -H "Authorization: Bearer YOUR_TOKEN"

# Get recipe with ingredients
curl http://localhost:8080/v1/recipes/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

### Inbound (GRN, QC, Putaway)

#### Create Gate Receive (GRN)
```bash
curl -X POST http://localhost:8080/v1/inbound/gate-receive \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "vehicle_no": "ABC-1234",
    "invoice_no": "INV-2024-001"
  }'
```

#### Add GRN Lines
```bash
curl -X POST http://localhost:8080/v1/inbound/grn/1/lines \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "lines": [
      {"item_id": 1, "expected_qty": 100, "received_qty": 100, "uom": "KG", "vendor_lot": "VL-001"},
      {"item_id": 2, "expected_qty": 50, "received_qty": 48, "uom": "KG"}
    ]
  }'
```

#### Get GRN Details
```bash
curl http://localhost:8080/v1/inbound/grn/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Submit QC Results
```bash
curl -X POST http://localhost:8080/v1/inbound/qc/submit \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "grn_id": 1,
    "items": [
      {"item_id": 1, "received_qty": 100, "qc_pass_qty": 100, "qc_fail_qty": 0},
      {"item_id": 2, "received_qty": 48, "qc_pass_qty": 45, "qc_fail_qty": 3, "qc_notes": "Minor damage"}
    ]
  }'
```

#### Putaway (Create Lots & Move to Storage)
```bash
curl -X POST http://localhost:8080/v1/inbound/putaway \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "grn_id": 1,
    "lines": [
      {"item_id": 1, "qty": 100, "uom": "KG", "vendor_lot": "VL-001", "expiry_date": "2025-06-15", "to_location_id": 4},
      {"item_id": 2, "qty": 45, "uom": "KG", "to_location_id": 5}
    ]
  }'
```

---

### Inventory

#### Scan Barcode
```bash
curl -X POST http://localhost:8080/v1/scan/barcode \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"barcode": "OF2024012000001"}'
```

#### Create Movement
```bash
# MOVE inventory between locations
curl -X POST http://localhost:8080/v1/inventory/movements \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "movement_type": "MOVE",
    "reference_type": "TRANSFER",
    "remarks": "Moving to production staging",
    "lines": [
      {"lot_id": 1, "qty": 10, "from_location_id": 4, "to_location_id": 7}
    ]
  }'

# DISPATCH inventory
curl -X POST http://localhost:8080/v1/inventory/movements \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "movement_type": "DISPATCH",
    "reference_type": "SALES_ORDER",
    "reference_id": 123,
    "lines": [
      {"barcode": "OF2024012000005", "qty": 5, "from_location_id": 12}
    ]
  }'

# ADJUSTMENT (with barcode)
curl -X POST http://localhost:8080/v1/inventory/movements \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "movement_type": "ADJUSTMENT",
    "reference_type": "CYCLE_COUNT",
    "remarks": "Found extra during count",
    "lines": [
      {"barcode": "OF2024012000001", "qty": 2, "to_location_id": 4}
    ]
  }'
```

#### Get Inventory Balance
```bash
# By location
curl "http://localhost:8080/v1/inventory/balance?location_id=4" \
  -H "Authorization: Bearer YOUR_TOKEN"

# By item
curl "http://localhost:8080/v1/inventory/balance?item_id=1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Get Inventory Ledger (Audit Log)
```bash
# Filter by date range
curl "http://localhost:8080/v1/inventory/ledger?from=2024-01-01&to=2024-01-31" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Filter by lot
curl "http://localhost:8080/v1/inventory/ledger?lot_id=1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Trace Lot (Full Traceability)
```bash
curl http://localhost:8080/v1/trace/lot/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

### Picking

#### Get Picking Assignments
```bash
# All assignments for a user
curl "http://localhost:8080/v1/picking/assignments?user_id=3&status=PENDING" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Create Picking Assignment
```bash
curl -X POST http://localhost:8080/v1/picking/assignments \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "reference_type": "PRODUCTION_ORDER",
    "reference_id": 1,
    "assigned_to": 3,
    "priority": 8,
    "lines": [
      {"item_id": 1, "from_location_id": 4, "to_location_id": 7, "requested_qty": 0.5},
      {"item_id": 6, "from_location_id": 5, "to_location_id": 7, "requested_qty": 0.03}
    ]
  }'
```

#### Confirm Picking
```bash
curl -X POST http://localhost:8080/v1/picking/confirm \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 3,
    "assignment_id": 1,
    "lines": [
      {"lot_id": 1, "qty": 0.5, "from_location_id": 4, "to_location_id": 7, "line_id": 1},
      {"barcode": "OF2024012000002", "qty": 0.03, "from_location_id": 5, "to_location_id": 7, "line_id": 2}
    ]
  }'
```

---

### Production

#### Get Production Orders
```bash
# Filter by status
curl "http://localhost:8080/v1/production/orders?status=READY" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Filter by station
curl "http://localhost:8080/v1/production/orders?station_id=1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Create Production Order
```bash
curl -X POST http://localhost:8080/v1/production/orders \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "recipe_version_id": 1,
    "planned_qty": 10,
    "uom": "EA",
    "station_id": 1,
    "priority": 7
  }'
```

#### Get Dispense Sequence
```bash
curl http://localhost:8080/v1/production/orders/1/dispense-sequence \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Start Dispensing Session
```bash
curl -X POST http://localhost:8080/v1/production/dispense/start \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 3,
    "batch_id": "BATCH2024012000001",
    "station_id": 1,
    "scale_id": 1
  }'
```

#### Scan Ingredient During Dispensing
```bash
curl -X POST http://localhost:8080/v1/production/dispense/scan-ingredient \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 3,
    "batch_id": "BATCH2024012000001",
    "step_id": 1,
    "barcode": "OF2024012000001"
  }'
```

#### Record Weight (Scale Reading)
```bash
curl -X POST http://localhost:8080/v1/production/dispense/record-weight \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 3,
    "batch_id": "BATCH2024012000001",
    "step_id": 1,
    "lot_id": 1,
    "scale_id": 1,
    "weight": 5.02,
    "uom": "KG",
    "captured_at": "2024-01-20T10:30:00Z",
    "location_id": 7
  }'
```

Response includes tolerance validation:
```json
{
  "success": true,
  "data": {
    "result": "PASS",
    "expected": {"target": 5.0, "min": 4.9, "max": 5.1},
    "actual": 5.02,
    "variance_percent": 0.4,
    "within_tolerance": true,
    "consumed": true,
    "next_step_id": 2,
    "completed_steps": 1,
    "total_steps": 6
  }
}
```

#### Complete Production Order
```bash
curl -X POST http://localhost:8080/v1/production/complete \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 3,
    "batch_id": "BATCH2024012000001",
    "output": [
      {"item_id": 19, "qty": 10, "uom": "EA", "to_location_id": 11}
    ],
    "yield_weight": 7.5,
    "yield_uom": "KG",
    "remarks": "Batch completed successfully"
  }'
```

---

## Architecture

### Hard Rules Implemented

1. **No Direct Inventory Updates**: All stock changes go through `inventory_ledger` (append-only) and update `inventory_balance` as a projection.

2. **Lot-Aware Movements**: Items with `lot_policy = 'required'` must have a lot_id for any movement.

3. **Location Rules**: Server-side enforcement of allowed categories/items per location.

4. **QC Enforcement**: QC status must be PASS for putaway, consume, or dispatch (override requires supervisor role + reason).

5. **Append-Only Ledger**: Ledger rows are never updated or deleted.

### Key Tables

- `inventory_ledger`: Append-only audit log of all movements
- `inventory_balance`: Cached projection (lot_id + location_id → qty)
- `lots`: Batch/lot tracking with QC status and expiry
- `location_rules`: ALLOW/DENY rules per location

### Movement Types

| Type | Description |
|------|-------------|
| PUTAWAY | Incoming goods placed into storage |
| MOVE | Transfer between locations |
| PICK | Pick for order/production |
| DISPATCH | Ship out / consume for sale |
| DAMAGE | Write-off damaged goods |
| ADJUSTMENT | Inventory corrections |
| CONSUME | Use in production |
| PRODUCE | Output from production |

## Error Responses

All errors follow this format:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Description of what went wrong"
  }
}
```

Error codes:
- `VALIDATION_ERROR` (400) - Invalid input
- `AUTHENTICATION_ERROR` (401) - Missing/invalid token
- `AUTHORIZATION_ERROR` (403) - Insufficient permissions
- `NOT_FOUND` (404) - Resource not found
- `CONFLICT` (409) - Business rule violation
- `INTERNAL_ERROR` (500) - Server error

## License

Proprietary - All rights reserved.

