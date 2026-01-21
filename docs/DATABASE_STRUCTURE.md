# OvenFresh MMS - Database Structure

**Database:** MySQL 8.0+  
**Character Set:** utf8mb4  
**Collation:** utf8mb4_unicode_ci

---

## Table of Contents

1. [Entity Relationship Diagram](#entity-relationship-diagram)
2. [Table Descriptions](#table-descriptions)
3. [Core Tables](#core-tables)
4. [Inventory Tables](#inventory-tables)
5. [Inbound Tables](#inbound-tables)
6. [Production Tables](#production-tables)
7. [Picking Tables](#picking-tables)
8. [Audit Tables](#audit-tables)
9. [Index Strategy](#index-strategy)

---

## Entity Relationship Diagram

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                           MASTER DATA                                            │
├─────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  ┌──────────┐     ┌────────────┐     ┌───────────┐                              │
│  │  users   │     │ categories │     │ locations │◄─────┐                       │
│  └────┬─────┘     └─────┬──────┘     └─────┬─────┘      │                       │
│       │                 │                  │            │ parent_id             │
│       │           ┌─────▼──────┐     ┌─────▼─────┐      │                       │
│       │           │   items    │     │ location  │──────┘                       │
│       │           └─────┬──────┘     │   rules   │                              │
│       │                 │            └───────────┘                              │
│       │                 │                                                       │
└───────┼─────────────────┼───────────────────────────────────────────────────────┘
        │                 │
        │                 │
┌───────┼─────────────────┼───────────────────────────────────────────────────────┐
│       │    INVENTORY    │                                                        │
├───────┼─────────────────┼───────────────────────────────────────────────────────┤
│       │                 │                                                        │
│       │           ┌─────▼──────┐                                                │
│       │           │    lots    │◄─────────────────────────┐                     │
│       │           └─────┬──────┘                          │                     │
│       │                 │                                 │                     │
│       │     ┌───────────┴───────────┐                     │                     │
│       │     │                       │                     │                     │
│       ▼     ▼                       ▼                     │                     │
│  ┌─────────────────┐    ┌───────────────────┐            │                     │
│  │ inventory_ledger│    │ inventory_balance │            │                     │
│  │  (APPEND-ONLY)  │    │   (PROJECTION)    │            │                     │
│  └─────────────────┘    └───────────────────┘            │                     │
│                                                          │                     │
└──────────────────────────────────────────────────────────┼─────────────────────┘
                                                           │
┌──────────────────────────────────────────────────────────┼─────────────────────┐
│                           INBOUND                        │                      │
├──────────────────────────────────────────────────────────┼─────────────────────┤
│                                                          │                      │
│  ┌─────────────┐        ┌───────────┐                   │                      │
│  │ grn_headers │───────►│ grn_lines │───────────────────┘                      │
│  └─────────────┘        └───────────┘     (creates lots on putaway)            │
│                                                                                 │
└─────────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────────┐
│                           PRODUCTION                                             │
├─────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  ┌─────────┐     ┌─────────────────┐     ┌────────────────────┐                 │
│  │ recipes │────►│ recipe_versions │────►│ recipe_ingredients │                 │
│  └─────────┘     └────────┬────────┘     └────────────────────┘                 │
│                           │                                                      │
│                           ▼                                                      │
│                  ┌─────────────────────┐                                        │
│                  │ production_orders   │                                        │
│                  └──────────┬──────────┘                                        │
│                             │                                                    │
│           ┌─────────────────┼─────────────────┐                                 │
│           │                 │                 │                                 │
│           ▼                 ▼                 ▼                                 │
│  ┌─────────────────┐ ┌──────────────┐ ┌─────────────────┐                      │
│  │ batch_consumption│ │scale_readings│ │  batch_outputs  │                      │
│  └─────────────────┘ └──────────────┘ └─────────────────┘                      │
│                                               │                                 │
│                                               │ (creates lots)                  │
│                                               ▼                                 │
│                                         ┌──────────┐                            │
│                                         │   lots   │                            │
│                                         └──────────┘                            │
│                                                                                  │
│  ┌──────────┐     ┌────────┐                                                   │
│  │ stations │────►│ scales │                                                   │
│  └──────────┘     └────────┘                                                   │
│                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────────┐
│                           PICKING                                                │
├─────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  ┌────────────────────┐     ┌───────────────┐                                   │
│  │ picking_assignments│────►│ picking_lines │                                   │
│  └────────────────────┘     └───────────────┘                                   │
│                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────┘
```

---

## Table Descriptions

| Table | Purpose | Records Type |
|-------|---------|--------------|
| `users` | System users and authentication | Master |
| `auth_tokens` | Session tokens (optional) | Transactional |
| `categories` | Item categorization | Master |
| `items` | Products, materials, packaging | Master |
| `locations` | Storage locations hierarchy | Master |
| `location_rules` | Storage rules per location | Master |
| `lots` | Batch/lot tracking | Transactional |
| `inventory_balance` | Current stock projection | Projection |
| `inventory_ledger` | All stock movements (audit) | Append-only |
| `grn_headers` | Goods received notes | Transactional |
| `grn_lines` | GRN line items | Transactional |
| `recipes` | Production recipes | Master |
| `recipe_versions` | Recipe version control | Master |
| `recipe_ingredients` | Recipe BOM | Master |
| `stations` | Production workstations | Master |
| `scales` | Weighing scales | Master |
| `production_orders` | Production batches | Transactional |
| `batch_consumption` | Ingredients consumed | Transactional |
| `scale_readings` | Raw scale data | Transactional |
| `batch_outputs` | Produced goods | Transactional |
| `picking_assignments` | Pick lists | Transactional |
| `picking_lines` | Pick list items | Transactional |
| `barcode_sequences` | Barcode generation | System |
| `qc_override_log` | QC override audit | Audit |

---

## Core Tables

### users

System users for authentication and audit.

```sql
CREATE TABLE users (
    id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    username        VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(255) NULL,
    role            ENUM('admin', 'supervisor', 'operator', 'viewer') NOT NULL DEFAULT 'operator',
    password_hash   VARCHAR(255) NOT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT UNSIGNED | Primary key |
| `username` | VARCHAR(50) | Login username (unique) |
| `name` | VARCHAR(100) | Display name |
| `email` | VARCHAR(255) | Email address (optional) |
| `role` | ENUM | Permission level |
| `password_hash` | VARCHAR(255) | bcrypt hashed password |
| `is_active` | TINYINT(1) | Account active flag |

---

### categories

Item categories for organization and location rules.

```sql
CREATE TABLE categories (
    category_id     INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(100) NOT NULL,
    description     VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### items

Products, raw materials, semi-finished goods, and packaging.

```sql
CREATE TABLE items (
    item_id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    sku             VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(200) NOT NULL,
    description     TEXT NULL,
    item_type       ENUM('RM', 'SFG', 'FG', 'PACK') NOT NULL,
    uom_base        VARCHAR(20) NOT NULL DEFAULT 'KG',
    lot_policy      ENUM('required', 'optional', 'none') NOT NULL DEFAULT 'required',
    category_id     INT UNSIGNED NULL,
    min_stock_qty   DECIMAL(18,4) NULL DEFAULT 0,
    reorder_qty     DECIMAL(18,4) NULL DEFAULT 0,
    shelf_life_days INT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL
);
```

| Column | Type | Description |
|--------|------|-------------|
| `item_type` | ENUM | RM=Raw Material, SFG=Semi-Finished, FG=Finished Goods, PACK=Packaging |
| `uom_base` | VARCHAR(20) | Base unit of measure (KG, L, EA, etc.) |
| `lot_policy` | ENUM | `required` = must have lot, `optional` = lot if available, `none` = no tracking |
| `shelf_life_days` | INT | Default days until expiry from manufacture |

---

### locations

Hierarchical storage locations.

```sql
CREATE TABLE locations (
    location_id     INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code            VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(100) NOT NULL,
    location_type   ENUM('ROOM', 'SHELF', 'BIN', 'STAGING', 'KITCHEN', 'DISPATCH') NOT NULL,
    parent_id       INT UNSIGNED NULL,
    path            VARCHAR(500) NULL COMMENT 'Materialized path for hierarchy',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (parent_id) REFERENCES locations(location_id) ON DELETE SET NULL
);
```

| Location Type | Description |
|---------------|-------------|
| `ROOM` | Top-level warehouse/area |
| `SHELF` | Shelving unit |
| `BIN` | Individual bin/slot |
| `STAGING` | Temporary staging area |
| `KITCHEN` | Production area |
| `DISPATCH` | Shipping/dispatch area |

---

### location_rules

Storage rules to restrict what can be stored where.

```sql
CREATE TABLE location_rules (
    rule_id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    location_id     INT UNSIGNED NOT NULL,
    rule_type       ENUM('ALLOW', 'DENY') NOT NULL,
    category_id     INT UNSIGNED NULL,
    item_id         INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (location_id) REFERENCES locations(location_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE CASCADE,
    
    CONSTRAINT chk_rule_target CHECK (category_id IS NOT NULL OR item_id IS NOT NULL)
);
```

**Rule Logic:**
1. If no rules defined → all items allowed
2. If ALLOW rules exist → only listed categories/items allowed
3. If DENY rules exist → listed categories/items blocked
4. DENY takes precedence over ALLOW

---

## Inventory Tables

### lots

Batch/lot tracking with full traceability.

```sql
CREATE TABLE lots (
    lot_id          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    barcode         VARCHAR(50) NOT NULL UNIQUE,
    item_id         INT UNSIGNED NOT NULL,
    source_type     ENUM('PURCHASE', 'PRODUCTION', 'TRANSFER', 'ADJUSTMENT') NOT NULL,
    source_ref_id   INT UNSIGNED NULL,
    vendor_lot      VARCHAR(100) NULL,
    mfg_date        DATE NULL,
    expiry_date     DATE NULL,
    qc_status       ENUM('PENDING', 'PASS', 'FAIL', 'HOLD') NOT NULL DEFAULT 'PENDING',
    status          ENUM('ACTIVE', 'CONSUMED', 'SCRAPPED', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
    qc_notes        TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (item_id) REFERENCES items(item_id)
);
```

| Column | Type | Description |
|--------|------|-------------|
| `barcode` | VARCHAR(50) | System-generated unique barcode |
| `source_type` | ENUM | Origin of the lot |
| `source_ref_id` | INT | Reference to GRN, production order, etc. |
| `vendor_lot` | VARCHAR(100) | Supplier's batch number |
| `qc_status` | ENUM | Quality control status |
| `status` | ENUM | Lot lifecycle status |

---

### inventory_balance

**Projection table** - cached current stock levels.

```sql
CREATE TABLE inventory_balance (
    lot_id          INT UNSIGNED NOT NULL,
    location_id     INT UNSIGNED NOT NULL,
    qty_on_hand     DECIMAL(18,4) NOT NULL DEFAULT 0,
    qty_reserved    DECIMAL(18,4) NOT NULL DEFAULT 0,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (lot_id, location_id),
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id),
    FOREIGN KEY (location_id) REFERENCES locations(location_id)
);
```

| Column | Type | Description |
|--------|------|-------------|
| `qty_on_hand` | DECIMAL(18,4) | Physical quantity at location |
| `qty_reserved` | DECIMAL(18,4) | Reserved for picking/orders |

**Available Quantity** = `qty_on_hand - qty_reserved`

---

### inventory_ledger

**Append-only audit log** - source of truth for all movements.

```sql
CREATE TABLE inventory_ledger (
    ledger_id       BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    ts              DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    user_id         INT UNSIGNED NOT NULL,
    movement_type   ENUM('PUTAWAY', 'MOVE', 'PICK', 'DISPATCH', 'DAMAGE', 'ADJUSTMENT', 'CONSUME', 'PRODUCE') NOT NULL,
    reference_type  VARCHAR(50) NULL,
    reference_id    INT UNSIGNED NULL,
    item_id         INT UNSIGNED NOT NULL,
    lot_id          INT UNSIGNED NOT NULL,
    from_location_id INT UNSIGNED NULL,
    to_location_id  INT UNSIGNED NULL,
    qty_delta       DECIMAL(18,4) NOT NULL,
    uom             VARCHAR(20) NOT NULL,
    unit_cost       DECIMAL(18,4) NULL,
    remarks         TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (item_id) REFERENCES items(item_id),
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id),
    FOREIGN KEY (from_location_id) REFERENCES locations(location_id),
    FOREIGN KEY (to_location_id) REFERENCES locations(location_id)
);
```

| Column | Type | Description |
|--------|------|-------------|
| `ts` | DATETIME(3) | High-precision timestamp |
| `movement_type` | ENUM | Type of stock movement |
| `reference_type` | VARCHAR(50) | Source document type |
| `reference_id` | INT | Source document ID |
| `qty_delta` | DECIMAL(18,4) | **Signed** - negative for out, positive for in |

**IMPORTANT:** This table is **append-only**. Never UPDATE or DELETE rows.

---

## Inbound Tables

### grn_headers

Goods Received Notes header.

```sql
CREATE TABLE grn_headers (
    grn_id          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    grn_number      VARCHAR(50) NOT NULL UNIQUE,
    po_id           INT UNSIGNED NULL,
    vendor_id       INT UNSIGNED NULL,
    vehicle_no      VARCHAR(50) NULL,
    invoice_no      VARCHAR(100) NULL,
    received_by     INT UNSIGNED NOT NULL,
    received_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status          ENUM('DRAFT', 'PENDING_QC', 'QC_DONE', 'PUTAWAY_DONE', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
    remarks         TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (received_by) REFERENCES users(id)
);
```

**GRN Workflow:**
```
DRAFT → PENDING_QC → QC_DONE → PUTAWAY_DONE
                  ↘ CANCELLED
```

---

### grn_lines

GRN line items.

```sql
CREATE TABLE grn_lines (
    line_id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    grn_id          INT UNSIGNED NOT NULL,
    item_id         INT UNSIGNED NOT NULL,
    expected_qty    DECIMAL(18,4) NULL,
    received_qty    DECIMAL(18,4) NULL,
    qc_pass_qty     DECIMAL(18,4) NULL,
    qc_fail_qty     DECIMAL(18,4) NULL,
    putaway_qty     DECIMAL(18,4) NULL DEFAULT 0,
    uom             VARCHAR(20) NOT NULL,
    vendor_lot      VARCHAR(100) NULL,
    expiry_date     DATE NULL,
    qc_notes        TEXT NULL,
    lot_id          INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (grn_id) REFERENCES grn_headers(grn_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(item_id),
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id)
);
```

---

## Production Tables

### recipes

Production recipes.

```sql
CREATE TABLE recipes (
    recipe_id       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code            VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(200) NOT NULL,
    output_item_id  INT UNSIGNED NOT NULL,
    description     TEXT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (output_item_id) REFERENCES items(item_id)
);
```

---

### recipe_versions

Version control for recipes.

```sql
CREATE TABLE recipe_versions (
    recipe_version_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    recipe_id       INT UNSIGNED NOT NULL,
    version_no      INT UNSIGNED NOT NULL DEFAULT 1,
    effective_from  DATE NOT NULL,
    effective_to    DATE NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    approved_by     INT UNSIGNED NULL,
    approved_at     DATETIME NULL,
    notes           TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY (recipe_id, version_no),
    FOREIGN KEY (recipe_id) REFERENCES recipes(recipe_id) ON DELETE CASCADE
);
```

---

### recipe_ingredients

Bill of Materials for recipes.

```sql
CREATE TABLE recipe_ingredients (
    id                  INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    recipe_version_id   INT UNSIGNED NOT NULL,
    ingredient_item_id  INT UNSIGNED NOT NULL,
    target_qty          DECIMAL(18,4) NOT NULL,
    uom                 VARCHAR(20) NOT NULL,
    tolerance_min       DECIMAL(18,4) NOT NULL DEFAULT 0,
    tolerance_max       DECIMAL(18,4) NOT NULL DEFAULT 0,
    sequence_no         INT UNSIGNED NOT NULL,
    is_critical         TINYINT(1) NOT NULL DEFAULT 1,
    instructions        TEXT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY (recipe_version_id, sequence_no),
    FOREIGN KEY (recipe_version_id) REFERENCES recipe_versions(recipe_version_id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_item_id) REFERENCES items(item_id)
);
```

| Column | Type | Description |
|--------|------|-------------|
| `target_qty` | DECIMAL(18,4) | Target quantity per unit output |
| `tolerance_min` | DECIMAL(18,4) | Minimum acceptable quantity |
| `tolerance_max` | DECIMAL(18,4) | Maximum acceptable quantity |
| `sequence_no` | INT | Dispensing order |
| `is_critical` | TINYINT(1) | If true, out-of-tolerance fails the batch |

---

### stations

Production workstations.

```sql
CREATE TABLE stations (
    station_id      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code            VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(100) NOT NULL,
    station_type    ENUM('MIXING', 'BAKING', 'PACKAGING', 'GENERAL') NOT NULL DEFAULT 'GENERAL',
    location_id     INT UNSIGNED NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (location_id) REFERENCES locations(location_id)
);
```

---

### scales

Weighing scales configuration.

```sql
CREATE TABLE scales (
    scale_id        INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code            VARCHAR(50) NOT NULL UNIQUE,
    name            VARCHAR(100) NOT NULL,
    station_id      INT UNSIGNED NULL,
    ip_address      VARCHAR(50) NULL,
    port            INT NULL,
    protocol        VARCHAR(50) NULL,
    capacity_kg     DECIMAL(10,2) NULL,
    precision_g     DECIMAL(10,4) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    last_calibration DATE NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (station_id) REFERENCES stations(station_id)
);
```

---

### production_orders

Production batch orders.

```sql
CREATE TABLE production_orders (
    order_id            INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    batch_id            VARCHAR(50) NOT NULL UNIQUE,
    recipe_version_id   INT UNSIGNED NOT NULL,
    planned_qty         DECIMAL(18,4) NOT NULL,
    actual_qty          DECIMAL(18,4) NULL,
    uom                 VARCHAR(20) NOT NULL,
    status              ENUM('DRAFT', 'READY', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
    priority            INT UNSIGNED NOT NULL DEFAULT 5,
    station_id          INT UNSIGNED NULL,
    planned_start       DATETIME NULL,
    actual_start        DATETIME NULL,
    actual_end          DATETIME NULL,
    started_by          INT UNSIGNED NULL,
    completed_by        INT UNSIGNED NULL,
    remarks             TEXT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (recipe_version_id) REFERENCES recipe_versions(recipe_version_id),
    FOREIGN KEY (station_id) REFERENCES stations(station_id)
);
```

**Production Order Workflow:**
```
DRAFT → READY → IN_PROGRESS → COMPLETED
              ↘ CANCELLED
```

---

### batch_consumption

Ingredients consumed during production.

```sql
CREATE TABLE batch_consumption (
    id                  INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    batch_id            VARCHAR(50) NOT NULL,
    step_id             INT UNSIGNED NOT NULL,
    ingredient_item_id  INT UNSIGNED NOT NULL,
    lot_id              INT UNSIGNED NOT NULL,
    location_id         INT UNSIGNED NULL,
    qty_used            DECIMAL(18,4) NOT NULL,
    uom                 VARCHAR(20) NOT NULL,
    result              ENUM('PASS', 'FAIL', 'OVERRIDE') NOT NULL,
    override_by         INT UNSIGNED NULL,
    override_reason     TEXT NULL,
    captured_at         DATETIME NOT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id),
    FOREIGN KEY (ingredient_item_id) REFERENCES items(item_id)
);
```

---

### scale_readings

Raw scale readings for audit.

```sql
CREATE TABLE scale_readings (
    reading_id      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    batch_id        VARCHAR(50) NOT NULL,
    step_id         INT UNSIGNED NOT NULL,
    scale_id        INT UNSIGNED NOT NULL,
    lot_id          INT UNSIGNED NULL,
    weight          DECIMAL(18,4) NOT NULL,
    uom             VARCHAR(20) NOT NULL DEFAULT 'KG',
    tare_weight     DECIMAL(18,4) NULL,
    net_weight      DECIMAL(18,4) NULL,
    captured_at     DATETIME NOT NULL,
    raw_payload     TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (scale_id) REFERENCES scales(scale_id),
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id)
);
```

---

### batch_outputs

Produced goods from production.

```sql
CREATE TABLE batch_outputs (
    id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    batch_id        VARCHAR(50) NOT NULL,
    output_item_id  INT UNSIGNED NOT NULL,
    produced_lot_id INT UNSIGNED NOT NULL,
    qty_produced    DECIMAL(18,4) NOT NULL,
    uom             VARCHAR(20) NOT NULL,
    to_location_id  INT UNSIGNED NOT NULL,
    yield_weight    DECIMAL(18,4) NULL,
    yield_uom       VARCHAR(20) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (output_item_id) REFERENCES items(item_id),
    FOREIGN KEY (produced_lot_id) REFERENCES lots(lot_id),
    FOREIGN KEY (to_location_id) REFERENCES locations(location_id)
);
```

---

## Picking Tables

### picking_assignments

Pick list headers.

```sql
CREATE TABLE picking_assignments (
    assignment_id   INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    assignment_no   VARCHAR(50) NOT NULL UNIQUE,
    reference_type  VARCHAR(50) NULL,
    reference_id    INT UNSIGNED NULL,
    assigned_to     INT UNSIGNED NULL,
    priority        INT UNSIGNED NOT NULL DEFAULT 5,
    status          ENUM('PENDING', 'ASSIGNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    due_at          DATETIME NULL,
    started_at      DATETIME NULL,
    completed_at    DATETIME NULL,
    remarks         TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assigned_to) REFERENCES users(id)
);
```

---

### picking_lines

Pick list line items.

```sql
CREATE TABLE picking_lines (
    line_id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    assignment_id   INT UNSIGNED NOT NULL,
    item_id         INT UNSIGNED NOT NULL,
    lot_id          INT UNSIGNED NULL,
    from_location_id INT UNSIGNED NOT NULL,
    to_location_id  INT UNSIGNED NOT NULL,
    requested_qty   DECIMAL(18,4) NOT NULL,
    picked_qty      DECIMAL(18,4) NULL DEFAULT 0,
    uom             VARCHAR(20) NOT NULL,
    status          ENUM('PENDING', 'PARTIAL', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    picked_lot_id   INT UNSIGNED NULL,
    picked_at       DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assignment_id) REFERENCES picking_assignments(assignment_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(item_id),
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id),
    FOREIGN KEY (from_location_id) REFERENCES locations(location_id),
    FOREIGN KEY (to_location_id) REFERENCES locations(location_id)
);
```

---

## Audit Tables

### barcode_sequences

Sequence generator for unique barcodes.

```sql
CREATE TABLE barcode_sequences (
    prefix          VARCHAR(20) PRIMARY KEY,
    current_seq     BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

### qc_override_log

Audit log for QC overrides.

```sql
CREATE TABLE qc_override_log (
    id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    lot_id          INT UNSIGNED NOT NULL,
    override_by     INT UNSIGNED NOT NULL,
    from_status     ENUM('PENDING', 'PASS', 'FAIL', 'HOLD') NOT NULL,
    to_status       ENUM('PENDING', 'PASS', 'FAIL', 'HOLD') NOT NULL,
    reason          TEXT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (lot_id) REFERENCES lots(lot_id),
    FOREIGN KEY (override_by) REFERENCES users(id)
);
```

---

## Index Strategy

### Primary Indexes

All tables have primary keys on their ID columns.

### Foreign Key Indexes

All foreign key columns are indexed automatically.

### Additional Indexes

```sql
-- Inventory Ledger (high-volume queries)
CREATE INDEX idx_ledger_ts ON inventory_ledger(ts);
CREATE INDEX idx_ledger_movement ON inventory_ledger(movement_type);
CREATE INDEX idx_ledger_reference ON inventory_ledger(reference_type, reference_id);
CREATE INDEX idx_ledger_item ON inventory_ledger(item_id);
CREATE INDEX idx_ledger_lot ON inventory_ledger(lot_id);
CREATE INDEX idx_ledger_from_location ON inventory_ledger(from_location_id);
CREATE INDEX idx_ledger_to_location ON inventory_ledger(to_location_id);

-- Lots
CREATE INDEX idx_lots_item ON lots(item_id);
CREATE INDEX idx_lots_source ON lots(source_type, source_ref_id);
CREATE INDEX idx_lots_qc_status ON lots(qc_status);
CREATE INDEX idx_lots_status ON lots(status);
CREATE INDEX idx_lots_expiry ON lots(expiry_date);

-- Inventory Balance
CREATE INDEX idx_inv_balance_location ON inventory_balance(location_id);
CREATE INDEX idx_inv_balance_qty ON inventory_balance(qty_on_hand);

-- Production
CREATE INDEX idx_production_status ON production_orders(status);
CREATE INDEX idx_production_station ON production_orders(station_id);
CREATE INDEX idx_batch_consumption_batch ON batch_consumption(batch_id);
CREATE INDEX idx_batch_consumption_lot ON batch_consumption(lot_id);

-- Picking
CREATE INDEX idx_picking_status ON picking_assignments(status);
CREATE INDEX idx_picking_assigned_to ON picking_assignments(assigned_to);
```

---

## Data Integrity Rules

### Append-Only Ledger

The `inventory_ledger` table must **never** have rows updated or deleted. All corrections must be made by inserting new adjustment entries.

### Balance Consistency

The `inventory_balance` table should always reflect the sum of all ledger entries:
```sql
-- Validation query (should return zero differences)
SELECT 
    l.lot_id, 
    l.location_id,
    SUM(CASE 
        WHEN il.to_location_id = l.location_id THEN il.qty_delta
        WHEN il.from_location_id = l.location_id THEN -ABS(il.qty_delta)
        ELSE 0
    END) as calculated_qty,
    ib.qty_on_hand as stored_qty
FROM (
    SELECT DISTINCT lot_id, location_id FROM inventory_balance
) l
LEFT JOIN inventory_ledger il ON il.lot_id = l.lot_id 
    AND (il.from_location_id = l.location_id OR il.to_location_id = l.location_id)
LEFT JOIN inventory_balance ib ON ib.lot_id = l.lot_id AND ib.location_id = l.location_id
GROUP BY l.lot_id, l.location_id, ib.qty_on_hand
HAVING calculated_qty != stored_qty;
```

### Lot Policy Enforcement

Items with `lot_policy = 'required'` must always have a `lot_id` in movements.

### QC Enforcement

Lots must have `qc_status = 'PASS'` for:
- PUTAWAY movements
- CONSUME movements
- DISPATCH movements
- PICK movements (configurable)

---

*Database structure documentation for OvenFresh MMS v1.0.0*

