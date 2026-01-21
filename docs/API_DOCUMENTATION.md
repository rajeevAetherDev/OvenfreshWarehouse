# OvenFresh MMS - API Documentation

**Version:** 1.0.0  
**Base URL:** `http://localhost:8080`  
**Content-Type:** `application/json`

---

## Table of Contents

1. [Authentication](#authentication)
2. [Error Handling](#error-handling)
3. [API Endpoints](#api-endpoints)
   - [Auth](#auth)
   - [Users](#users)
   - [Master Data](#master-data)
   - [Inbound (GRN, QC, Putaway)](#inbound)
   - [Inventory](#inventory)
   - [Scanning](#scanning)
   - [Picking](#picking)
   - [Production](#production)
   - [Traceability](#traceability)

---

## Authentication

All API endpoints (except `/v1/auth/login` and `/health`) require JWT authentication.

### Request Header

```
Authorization: Bearer <token>
```

### Token Lifetime

Default: 24 hours (86400 seconds). Configurable via `JWT_EXPIRES_IN` environment variable.

### Role Hierarchy

| Role | Level | Permissions |
|------|-------|-------------|
| `admin` | 4 | Full access, user management |
| `supervisor` | 3 | Override QC, manage production |
| `operator` | 2 | Standard operations |
| `viewer` | 1 | Read-only access |

---

## Error Handling

### Error Response Format

```json
{
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable error message"
  }
}
```

### Error Codes

| HTTP Status | Code | Description |
|-------------|------|-------------|
| 400 | `VALIDATION_ERROR` | Invalid request data |
| 401 | `AUTHENTICATION_ERROR` | Missing or invalid token |
| 403 | `AUTHORIZATION_ERROR` | Insufficient permissions |
| 404 | `NOT_FOUND` | Resource not found |
| 409 | `CONFLICT` | Business rule violation |
| 500 | `INTERNAL_ERROR` | Server error |

---

## API Endpoints

---

## Auth

### POST /v1/auth/login

Authenticate user and receive JWT token.

**Authentication:** None required

**Request Body:**
```json
{
  "username": "string (required)",
  "password": "string (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "expires_in": 86400,
  "expires_at": "2024-01-21T10:30:00+00:00",
  "user": {
    "id": 1,
    "username": "admin",
    "name": "System Administrator",
    "email": "admin@ovenfresh.local",
    "role": "admin"
  }
}
```

**Error Response (401):**
```json
{
  "error": {
    "code": "AUTHENTICATION_ERROR",
    "message": "Invalid username or password"
  }
}
```

---

### GET /v1/auth/me

Get current authenticated user information.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "username": "admin",
    "name": "System Administrator",
    "email": "admin@ovenfresh.local",
    "role": "admin",
    "created_at": "2024-01-20 10:00:00"
  }
}
```

---

### POST /v1/auth/logout

Logout current user (client should discard token).

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

### POST /v1/auth/change-password

Change password for authenticated user.

**Authentication:** Required

**Request Body:**
```json
{
  "current_password": "string (required)",
  "new_password": "string (required, min 8 chars)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Password changed successfully"
}
```

---

## Users

### GET /v1/users

List all users.

**Authentication:** Required (admin only)

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "username": "admin",
      "name": "System Administrator",
      "email": "admin@ovenfresh.local",
      "role": "admin",
      "is_active": 1,
      "created_at": "2024-01-20 10:00:00",
      "updated_at": "2024-01-20 10:00:00"
    }
  ]
}
```

---

### POST /v1/users

Create a new user.

**Authentication:** Required (admin only)

**Request Body:**
```json
{
  "username": "string (required, unique)",
  "name": "string (required)",
  "email": "string (optional)",
  "password": "string (required)",
  "role": "string (required: admin|supervisor|operator|viewer)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "User created successfully",
  "data": {
    "id": 4,
    "username": "operator2",
    "name": "Line Operator 2",
    "email": "operator2@ovenfresh.local",
    "role": "operator"
  }
}
```

---

## Master Data

### GET /v1/locations/tree

Get locations as hierarchical tree structure.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "tree": [
      {
        "location_id": 1,
        "code": "WH-MAIN",
        "name": "Main Warehouse",
        "location_type": "ROOM",
        "parent_id": null,
        "path": "/WH-MAIN",
        "is_active": 1,
        "children": [
          {
            "location_id": 6,
            "code": "STG-RECV",
            "name": "Receiving Staging",
            "location_type": "STAGING",
            "parent_id": 1,
            "path": "/WH-MAIN/STG-RECV",
            "is_active": 1
          }
        ]
      }
    ],
    "flat": [...]
  }
}
```

---

### GET /v1/locations

Get flat list of locations.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `type` | string | Filter by location_type (ROOM, SHELF, BIN, STAGING, KITCHEN, DISPATCH) |
| `active` | string | Filter by active status ("1" or "0", default "1") |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "location_id": 1,
      "code": "WH-MAIN",
      "name": "Main Warehouse",
      "location_type": "ROOM",
      "parent_id": null,
      "path": "/WH-MAIN",
      "is_active": 1
    }
  ]
}
```

---

### GET /v1/locations/{location_id}

Get single location with rules.

**Authentication:** Required

**Path Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `location_id` | integer | Location ID |

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "location_id": 2,
    "code": "WH-COLD",
    "name": "Cold Storage",
    "location_type": "ROOM",
    "parent_id": null,
    "path": "/WH-COLD",
    "is_active": 1,
    "rules": [
      {
        "rule_id": 1,
        "location_id": 2,
        "rule_type": "ALLOW",
        "category_id": 2,
        "item_id": null,
        "category_name": "Dairy"
      }
    ]
  }
}
```

---

### GET /v1/items

Get list of items.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `type` | string | Filter by item_type (RM, SFG, FG, PACK) |
| `category_id` | integer | Filter by category |
| `active` | string | Filter by active status ("1" or "0", default "1") |
| `search` | string | Search by name or SKU |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "item_id": 1,
      "sku": "RM-FLOUR-AP",
      "name": "All Purpose Flour",
      "description": null,
      "item_type": "RM",
      "uom_base": "KG",
      "lot_policy": "required",
      "category_id": 1,
      "min_stock_qty": "0.0000",
      "reorder_qty": "0.0000",
      "shelf_life_days": 180,
      "is_active": 1,
      "category_name": "Flour & Grains"
    }
  ]
}
```

---

### GET /v1/items/{item_id}

Get single item details.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "item_id": 1,
    "sku": "RM-FLOUR-AP",
    "name": "All Purpose Flour",
    "item_type": "RM",
    "uom_base": "KG",
    "lot_policy": "required",
    "category_id": 1,
    "shelf_life_days": 180,
    "category_name": "Flour & Grains"
  }
}
```

---

### GET /v1/categories

Get list of categories.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `active` | string | Filter by active status ("1" or "0", default "1") |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "category_id": 1,
      "name": "Flour & Grains",
      "description": "All types of flour, wheat, and grain products",
      "is_active": 1
    }
  ]
}
```

---

### GET /v1/stations

Get list of production stations.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `type` | string | Filter by station_type (MIXING, BAKING, PACKAGING, GENERAL) |
| `active` | string | Filter by active status |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "station_id": 1,
      "code": "MIX-01",
      "name": "Mixing Station 1",
      "station_type": "MIXING",
      "location_id": 9,
      "is_active": 1,
      "location_name": "Mixing Station Area"
    }
  ]
}
```

---

### GET /v1/scales

Get list of scales.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `station_id` | integer | Filter by station |
| `active` | string | Filter by active status |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "scale_id": 1,
      "code": "SCL-MIX-01",
      "name": "Mixing Scale 1",
      "station_id": 1,
      "capacity_kg": "50.00",
      "precision_g": "1.0000",
      "is_active": 1,
      "station_name": "Mixing Station 1"
    }
  ]
}
```

---

### GET /v1/recipes

Get list of recipes.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "recipe_id": 1,
      "code": "RCP-BREAD-WH",
      "name": "White Bread Recipe",
      "output_item_id": 19,
      "is_active": 1,
      "output_item_name": "White Loaf Bread",
      "output_item_sku": "FG-BREAD-WH",
      "version_count": 1,
      "current_version": 1
    }
  ]
}
```

---

### GET /v1/recipes/{recipe_id}

Get recipe with versions and ingredients.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "recipe_id": 1,
    "code": "RCP-BREAD-WH",
    "name": "White Bread Recipe",
    "output_item_id": 19,
    "output_item_name": "White Loaf Bread",
    "output_item_sku": "FG-BREAD-WH",
    "output_uom": "EA",
    "versions": [
      {
        "recipe_version_id": 1,
        "recipe_id": 1,
        "version_no": 1,
        "effective_from": "2024-01-01",
        "is_active": 1
      }
    ],
    "active_version": {...},
    "ingredients": [
      {
        "id": 1,
        "recipe_version_id": 1,
        "ingredient_item_id": 2,
        "target_qty": "0.5000",
        "uom": "KG",
        "tolerance_min": "0.4900",
        "tolerance_max": "0.5100",
        "sequence_no": 1,
        "is_critical": 1,
        "instructions": "Sift flour before adding",
        "ingredient_name": "Bread Flour",
        "ingredient_sku": "RM-FLOUR-BR"
      }
    ]
  }
}
```

---

## Inbound

### POST /v1/inbound/gate-receive

Create a new Goods Received Note (GRN).

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "po_id": "integer (optional, purchase order reference)",
  "vendor_id": "integer (optional)",
  "vehicle_no": "string (optional)",
  "invoice_no": "string (optional)",
  "remarks": "string (optional)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "grn_id": 1,
    "grn_number": "GRN2024012000001",
    "status": "DRAFT",
    "message": "GRN created successfully"
  }
}
```

---

### POST /v1/inbound/grn/{grn_id}/lines

Add lines to a GRN.

**Authentication:** Required

**Request Body:**
```json
{
  "lines": [
    {
      "item_id": "integer (required)",
      "expected_qty": "decimal (optional)",
      "received_qty": "decimal (optional)",
      "uom": "string (optional, defaults to item's uom_base)",
      "vendor_lot": "string (optional)",
      "expiry_date": "date (optional, YYYY-MM-DD)"
    }
  ]
}
```

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "grn_id": 1,
    "lines_added": 2,
    "lines": [
      {"line_id": 1, "item_id": 1, "item_name": "All Purpose Flour"},
      {"line_id": 2, "item_id": 2, "item_name": "Bread Flour"}
    ]
  }
}
```

---

### GET /v1/inbound/grn

List GRNs.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Filter by status (DRAFT, PENDING_QC, QC_DONE, PUTAWAY_DONE, CANCELLED) |
| `from` | date | Filter by received_at >= |
| `to` | date | Filter by received_at <= |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "grn_id": 1,
      "grn_number": "GRN2024012000001",
      "po_id": null,
      "vehicle_no": "ABC-1234",
      "invoice_no": "INV-001",
      "received_by": 1,
      "status": "DRAFT",
      "received_at": "2024-01-20 10:00:00",
      "received_by_name": "System Administrator",
      "line_count": 2
    }
  ]
}
```

---

### GET /v1/inbound/grn/{grn_id}

Get GRN details with lines.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "grn_id": 1,
    "grn_number": "GRN2024012000001",
    "status": "QC_DONE",
    "received_by_name": "System Administrator",
    "lines": [
      {
        "line_id": 1,
        "grn_id": 1,
        "item_id": 1,
        "expected_qty": "100.0000",
        "received_qty": "100.0000",
        "qc_pass_qty": "100.0000",
        "qc_fail_qty": "0.0000",
        "putaway_qty": "0.0000",
        "uom": "KG",
        "vendor_lot": "VL-001",
        "item_name": "All Purpose Flour",
        "sku": "RM-FLOUR-AP",
        "lot_policy": "required"
      }
    ]
  }
}
```

---

### POST /v1/inbound/qc/submit

Submit QC inspection results.

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "grn_id": "integer (required)",
  "items": [
    {
      "item_id": "integer (required)",
      "received_qty": "decimal (optional)",
      "qc_pass_qty": "decimal (required)",
      "qc_fail_qty": "decimal (optional)",
      "qc_notes": "string (optional)"
    }
  ]
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "QC submitted successfully",
  "data": {
    "grn_id": 1,
    "status": "QC_DONE",
    "items_processed": 2
  }
}
```

---

### POST /v1/inbound/putaway

Create lots and putaway inventory from GRN.

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "grn_id": "integer (required)",
  "lines": [
    {
      "item_id": "integer (required)",
      "qty": "decimal (required)",
      "uom": "string (optional)",
      "vendor_lot": "string (optional)",
      "mfg_date": "date (optional, YYYY-MM-DD)",
      "expiry_date": "date (optional, YYYY-MM-DD)",
      "to_location_id": "integer (required)"
    }
  ]
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Putaway completed successfully",
  "data": {
    "grn_id": 1,
    "status": "PUTAWAY_DONE",
    "lots_created": 2,
    "lots": [
      {
        "lot_id": 1,
        "barcode": "OF2024012000001",
        "item_id": 1,
        "item_name": "All Purpose Flour",
        "qty": 100,
        "uom": "KG",
        "to_location_id": 4
      }
    ],
    "ledger_entries": [1, 2]
  }
}
```

---

## Inventory

### POST /v1/inventory/movements

Create inventory movement(s). **This is the primary endpoint for all stock changes.**

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "movement_type": "string (required: PUTAWAY|MOVE|PICK|DISPATCH|DAMAGE|ADJUSTMENT|CONSUME|PRODUCE)",
  "reference_type": "string (optional: GRN, SO, PRODUCTION_ORDER, TRANSFER, etc.)",
  "reference_id": "integer (optional)",
  "remarks": "string (optional)",
  "lines": [
    {
      "lot_id": "integer (required if no barcode)",
      "barcode": "string (required if no lot_id)",
      "item_id": "integer (optional, inferred from lot)",
      "qty": "decimal (required, positive)",
      "from_location_id": "integer (required for outbound movements)",
      "to_location_id": "integer (required for inbound movements)",
      "unit_cost": "decimal (optional)",
      "override_qc": "boolean (optional, requires supervisor role)",
      "override_reason": "string (required if override_qc=true)"
    }
  ]
}
```

**Movement Types:**

| Type | From Location | To Location | Description |
|------|---------------|-------------|-------------|
| `PUTAWAY` | ❌ | ✅ | Place goods into storage |
| `MOVE` | ✅ | ✅ | Transfer between locations |
| `PICK` | ✅ | ✅ | Pick for order/production |
| `DISPATCH` | ✅ | ❌ | Ship out / final consumption |
| `DAMAGE` | ✅ | ❌ | Write-off damaged goods |
| `ADJUSTMENT` | ⚪ | ⚪ | Corrections (+ or -) |
| `CONSUME` | ✅ | ❌ | Use in production |
| `PRODUCE` | ❌ | ✅ | Output from production |

**Success Response (200):**
```json
{
  "success": true,
  "message": "Movement recorded successfully",
  "data": {
    "movement_type": "MOVE",
    "reference_type": "TRANSFER",
    "reference_id": null,
    "ledger_entries_created": 1,
    "ledger_ids": [5],
    "details": [
      {
        "ledger_id": 5,
        "lot_id": 1,
        "item_id": 1,
        "qty": 10,
        "from_location_id": 4,
        "to_location_id": 7
      }
    ]
  }
}
```

**Error Response (409 - Conflict):**
```json
{
  "error": {
    "code": "CONFLICT",
    "message": "Lot OF2024012000001 QC status is 'PENDING', not PASS. Override required for DISPATCH."
  }
}
```

---

### GET /v1/inventory/balance

Get inventory balance by location or item.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `location_id` | integer | Required if no item_id |
| `item_id` | integer | Required if no location_id |
| `include_empty` | string | Include zero balances ("1" or "0") |

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "balances": [
      {
        "lot_id": 1,
        "location_id": 4,
        "qty_on_hand": "90.0000",
        "qty_reserved": "5.0000",
        "barcode": "OF2024012000001",
        "vendor_lot": "VL-001",
        "expiry_date": "2025-06-15",
        "qc_status": "PASS",
        "lot_status": "ACTIVE",
        "item_id": 1,
        "item_name": "All Purpose Flour",
        "sku": "RM-FLOUR-AP",
        "item_type": "RM",
        "uom_base": "KG",
        "location_name": "Dry Storage Shelf A1",
        "location_code": "DRY-A1"
      }
    ],
    "totals": [
      {
        "item_id": 1,
        "item_name": "All Purpose Flour",
        "sku": "RM-FLOUR-AP",
        "uom": "KG",
        "total_on_hand": 90,
        "total_reserved": 5,
        "total_available": 85
      }
    ]
  }
}
```

---

### GET /v1/inventory/ledger

Get inventory ledger (audit log).

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `from` | date | Filter by ts >= (YYYY-MM-DD) |
| `to` | date | Filter by ts <= |
| `item_id` | integer | Filter by item |
| `lot_id` | integer | Filter by lot |
| `location_id` | integer | Filter by from or to location |
| `movement_type` | string | Filter by movement type |
| `reference_type` | string | Filter by reference type |
| `reference_id` | integer | Filter by reference ID |

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "count": 5,
    "entries": [
      {
        "ledger_id": 1,
        "ts": "2024-01-20 10:30:00.123",
        "user_id": 1,
        "movement_type": "PUTAWAY",
        "reference_type": "GRN",
        "reference_id": 1,
        "item_id": 1,
        "lot_id": 1,
        "from_location_id": null,
        "to_location_id": 4,
        "qty_delta": "100.0000",
        "uom": "KG",
        "unit_cost": null,
        "remarks": "Putaway from GRN GRN2024012000001",
        "user_name": "System Administrator",
        "item_name": "All Purpose Flour",
        "sku": "RM-FLOUR-AP",
        "lot_barcode": "OF2024012000001",
        "from_location_name": null,
        "to_location_name": "Dry Storage Shelf A1"
      }
    ]
  }
}
```

---

### GET /v1/inventory/lot/{lot_id}

Get lot details with current balances.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "lot": {
      "lot_id": 1,
      "barcode": "OF2024012000001",
      "item_id": 1,
      "source_type": "PURCHASE",
      "source_ref_id": 1,
      "vendor_lot": "VL-001",
      "mfg_date": null,
      "expiry_date": "2025-06-15",
      "qc_status": "PASS",
      "status": "ACTIVE"
    },
    "item": {
      "item_id": 1,
      "sku": "RM-FLOUR-AP",
      "name": "All Purpose Flour",
      "item_type": "RM",
      "uom_base": "KG"
    },
    "balances": [
      {
        "lot_id": 1,
        "location_id": 4,
        "qty_on_hand": "90.0000",
        "qty_reserved": "0.0000",
        "location_name": "Dry Storage Shelf A1"
      }
    ]
  }
}
```

---

## Scanning

### POST /v1/scan/barcode

Scan barcode and get lot information with current inventory.

**Authentication:** Required

**Request Body:**
```json
{
  "barcode": "string (required)",
  "user_id": "integer (optional)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "lot": {
      "lot_id": 1,
      "barcode": "OF2024012000001",
      "vendor_lot": "VL-001",
      "mfg_date": null,
      "expiry_date": "2025-06-15",
      "qc_status": "PASS",
      "status": "ACTIVE",
      "source_type": "PURCHASE",
      "created_at": "2024-01-20 10:30:00"
    },
    "item": {
      "item_id": 1,
      "sku": "RM-FLOUR-AP",
      "name": "All Purpose Flour",
      "item_type": "RM",
      "uom_base": "KG",
      "lot_policy": "required"
    },
    "inventory": {
      "total_available": 85,
      "uom": "KG",
      "locations": [
        {
          "location_id": 4,
          "location_name": "Dry Storage Shelf A1",
          "location_code": "DRY-A1",
          "qty_on_hand": 90,
          "qty_reserved": 5,
          "qty_available": 85
        }
      ]
    },
    "flags": {
      "is_expired": false,
      "days_to_expiry": 146,
      "qc_passed": true,
      "is_active": true
    }
  }
}
```

**Error Response (404):**
```json
{
  "error": {
    "code": "NOT_FOUND",
    "message": "Barcode 'INVALID123' not found"
  }
}
```

---

## Picking

### GET /v1/picking/assignments

List picking assignments.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by assigned user |
| `status` | string | Filter by status (PENDING, ASSIGNED, IN_PROGRESS, COMPLETED, CANCELLED) |
| `reference_type` | string | Filter by reference type |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "assignment_id": 1,
      "assignment_no": "PK2024012000001",
      "reference_type": "PRODUCTION_ORDER",
      "reference_id": 1,
      "assigned_to": 3,
      "priority": 8,
      "status": "ASSIGNED",
      "due_at": "2024-01-20 14:00:00",
      "assigned_to_name": "Line Operator 1",
      "total_lines": 6,
      "completed_lines": 0
    }
  ]
}
```

---

### GET /v1/picking/assignments/{assignment_id}

Get picking assignment details with lines.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "assignment_id": 1,
    "assignment_no": "PK2024012000001",
    "status": "ASSIGNED",
    "lines": [
      {
        "line_id": 1,
        "assignment_id": 1,
        "item_id": 2,
        "lot_id": 1,
        "from_location_id": 4,
        "to_location_id": 7,
        "requested_qty": "0.5000",
        "picked_qty": "0.0000",
        "uom": "KG",
        "status": "PENDING",
        "item_name": "Bread Flour",
        "sku": "RM-FLOUR-BR",
        "suggested_lot_barcode": "OF2024012000001",
        "from_location_name": "Dry Storage Shelf A1",
        "to_location_name": "Production Staging"
      }
    ]
  }
}
```

---

### POST /v1/picking/assignments

Create a new picking assignment.

**Authentication:** Required

**Request Body:**
```json
{
  "reference_type": "string (optional)",
  "reference_id": "integer (optional)",
  "assigned_to": "integer (optional, user_id)",
  "priority": "integer (optional, default 5)",
  "due_at": "datetime (optional)",
  "remarks": "string (optional)",
  "lines": [
    {
      "item_id": "integer (required)",
      "lot_id": "integer (optional, system suggests FEFO)",
      "from_location_id": "integer (required)",
      "to_location_id": "integer (required)",
      "requested_qty": "decimal (required)",
      "uom": "string (optional)"
    }
  ]
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Picking assignment created successfully",
  "data": {
    "assignment_id": 1,
    "assignment_no": "PK2024012000001",
    "status": "ASSIGNED",
    "lines_created": 6,
    "lines": [...]
  }
}
```

---

### POST /v1/picking/confirm

Confirm picking (creates PICK movement).

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "assignment_id": "integer (required)",
  "lines": [
    {
      "lot_id": "integer (required if no barcode)",
      "barcode": "string (required if no lot_id)",
      "qty": "decimal (required)",
      "from_location_id": "integer (required)",
      "to_location_id": "integer (required)",
      "line_id": "integer (optional, links to assignment line)"
    }
  ]
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Picking confirmed successfully",
  "data": {
    "assignment_id": 1,
    "assignment_no": "PK2024012000001",
    "status": "COMPLETED",
    "lines_confirmed": 6,
    "ledger_ids": [10, 11, 12, 13, 14, 15]
  }
}
```

---

## Production

### GET /v1/production/orders

List production orders.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Filter by status (DRAFT, READY, IN_PROGRESS, COMPLETED, CANCELLED) |
| `station_id` | integer | Filter by station |
| `batch_id` | string | Filter by batch ID |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "order_id": 1,
      "batch_id": "BATCH2024012000001",
      "recipe_version_id": 1,
      "planned_qty": "10.0000",
      "actual_qty": null,
      "uom": "EA",
      "status": "READY",
      "priority": 7,
      "station_id": 1,
      "planned_start": null,
      "version_no": 1,
      "recipe_code": "RCP-BREAD-WH",
      "recipe_name": "White Bread Recipe",
      "output_item_name": "White Loaf Bread",
      "station_name": "Mixing Station 1"
    }
  ]
}
```

---

### GET /v1/production/orders/{order_id}

Get production order details.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "order_id": 1,
    "batch_id": "BATCH2024012000001",
    "status": "IN_PROGRESS",
    "recipe_name": "White Bread Recipe",
    "consumption": [...],
    "outputs": [...]
  }
}
```

---

### GET /v1/production/orders/{order_id}/dispense-sequence

Get dispense sequence for production order.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "order": {...},
    "batch_id": "BATCH2024012000001",
    "total_steps": 6,
    "completed_steps": 2,
    "next_step_id": 3,
    "sequence": [
      {
        "step_id": 1,
        "ingredient_item_id": 2,
        "ingredient_name": "Bread Flour",
        "ingredient_sku": "RM-FLOUR-BR",
        "target_qty": 5.0,
        "tolerance_min": 4.9,
        "tolerance_max": 5.1,
        "uom": "KG",
        "is_critical": true,
        "instructions": "Sift flour before adding",
        "lot_policy": "required",
        "completed": true,
        "qty_used": 5.02,
        "result": "PASS",
        "is_next": false
      },
      {
        "step_id": 2,
        "ingredient_item_id": 10,
        "ingredient_name": "Instant Yeast",
        "target_qty": 0.07,
        "tolerance_min": 0.065,
        "tolerance_max": 0.075,
        "uom": "KG",
        "is_critical": true,
        "completed": true,
        "qty_used": 0.068,
        "result": "PASS",
        "is_next": false
      },
      {
        "step_id": 3,
        "ingredient_item_id": 12,
        "ingredient_name": "Table Salt",
        "target_qty": 0.1,
        "tolerance_min": 0.09,
        "tolerance_max": 0.11,
        "uom": "KG",
        "is_critical": false,
        "completed": false,
        "qty_used": 0,
        "result": null,
        "is_next": true
      }
    ]
  }
}
```

---

### POST /v1/production/orders

Create a new production order.

**Authentication:** Required

**Request Body:**
```json
{
  "recipe_version_id": "integer (required)",
  "planned_qty": "decimal (required)",
  "uom": "string (required)",
  "station_id": "integer (optional)",
  "planned_start": "datetime (optional)",
  "priority": "integer (optional, default 5)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Production order created successfully",
  "data": {
    "order_id": 1,
    "batch_id": "BATCH2024012000001",
    "status": "READY"
  }
}
```

---

### POST /v1/production/dispense/start

Start dispensing session for a batch.

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "batch_id": "string (required)",
  "station_id": "integer (required)",
  "scale_id": "integer (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Dispensing session started",
  "data": {
    "order": {...},
    "batch_id": "BATCH2024012000001",
    "total_steps": 6,
    "completed_steps": 0,
    "next_step_id": 1,
    "sequence": [...]
  }
}
```

---

### POST /v1/production/dispense/scan-ingredient

Scan ingredient barcode during dispensing.

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "batch_id": "string (required)",
  "step_id": "integer (required)",
  "barcode": "string (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "lot_id": 1,
    "barcode": "OF2024012000001",
    "item_id": 2,
    "item_name": "Bread Flour",
    "vendor_lot": "VL-001",
    "expiry_date": "2025-06-15",
    "qc_status": "PASS",
    "available_qty": 90,
    "locations": [...],
    "expected_ingredient": {
      "item_id": 2,
      "name": "Bread Flour",
      "target_qty": 5.0,
      "uom": "KG"
    },
    "match": true
  }
}
```

**Error Response (400 - Wrong Ingredient):**
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Scanned lot is 'All Purpose Flour' but expected 'Bread Flour'"
  }
}
```

---

### POST /v1/production/dispense/record-weight

Record weight from scale and consume ingredient.

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "batch_id": "string (required)",
  "step_id": "integer (required)",
  "lot_id": "integer (required)",
  "scale_id": "integer (required)",
  "weight": "decimal (required)",
  "uom": "string (required)",
  "captured_at": "datetime (required, ISO 8601)",
  "location_id": "integer (optional, inferred from lot)",
  "raw_payload": "string (optional, raw scale data)",
  "override_result": "boolean (optional, requires supervisor)",
  "override_reason": "string (required if override_result=true)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "result": "PASS",
    "expected": {
      "target": 5.0,
      "min": 4.9,
      "max": 5.1
    },
    "actual": 5.02,
    "variance_percent": 0.4,
    "within_tolerance": true,
    "is_critical": true,
    "consumed": true,
    "next_step_id": 2,
    "completed_steps": 1,
    "total_steps": 6
  }
}
```

**Weight Validation Results:**

| Result | Meaning |
|--------|---------|
| `PASS` | Weight within tolerance |
| `FAIL` | Weight out of tolerance on critical ingredient |
| `OVERRIDE` | Out of tolerance but supervisor overrode |

---

### POST /v1/production/complete

Complete production order and create output lots.

**Authentication:** Required

**Request Body:**
```json
{
  "user_id": "integer (required)",
  "batch_id": "string (required)",
  "output": [
    {
      "item_id": "integer (optional, defaults to recipe output)",
      "qty": "decimal (required)",
      "uom": "string (optional)",
      "to_location_id": "integer (required)"
    }
  ],
  "yield_weight": "decimal (optional)",
  "yield_uom": "string (optional)",
  "remarks": "string (optional)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Production order completed successfully",
  "data": {
    "success": true,
    "batch_id": "BATCH2024012000001",
    "order_id": 1,
    "status": "COMPLETED",
    "total_qty_produced": 10,
    "yield_weight": 7.5,
    "yield_uom": "KG",
    "produced_lots": [
      {
        "lot_id": 10,
        "barcode": "OF2024012000010",
        "item_id": 19,
        "qty_produced": 10,
        "uom": "EA",
        "to_location_id": 11
      }
    ]
  }
}
```

---

### GET /v1/production/scale-readings

Get scale readings.

**Authentication:** Required

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `batch_id` | string | Filter by batch (required if no scale_id) |
| `scale_id` | integer | Filter by scale (required if no batch_id) |

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "reading_id": 1,
      "batch_id": "BATCH2024012000001",
      "step_id": 1,
      "scale_id": 1,
      "lot_id": 1,
      "weight": "5.0200",
      "uom": "KG",
      "captured_at": "2024-01-20 10:30:00",
      "scale_name": "Mixing Scale 1",
      "barcode": "OF2024012000001"
    }
  ]
}
```

---

### GET /v1/production/batch/{batch_id}/consumption

Get consumption details for a batch.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "batch_id": "BATCH2024012000001",
    "consumption": [
      {
        "id": 1,
        "batch_id": "BATCH2024012000001",
        "step_id": 1,
        "ingredient_item_id": 2,
        "lot_id": 1,
        "location_id": 7,
        "qty_used": "5.0200",
        "uom": "KG",
        "result": "PASS",
        "ingredient_name": "Bread Flour",
        "barcode": "OF2024012000001",
        "vendor_lot": "VL-001",
        "location_name": "Production Staging"
      }
    ]
  }
}
```

---

### GET /v1/production/batch/{batch_id}/outputs

Get outputs for a batch.

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "batch_id": "BATCH2024012000001",
    "outputs": [
      {
        "id": 1,
        "batch_id": "BATCH2024012000001",
        "output_item_id": 19,
        "produced_lot_id": 10,
        "qty_produced": "10.0000",
        "uom": "EA",
        "to_location_id": 11,
        "yield_weight": "7.5000",
        "yield_uom": "KG",
        "output_name": "White Loaf Bread",
        "produced_barcode": "OF2024012000010",
        "qc_status": "PENDING",
        "location_name": "Packaging Area"
      }
    ]
  }
}
```

---

## Traceability

### GET /v1/trace/lot/{lot_id}

Get full traceability for a lot (upstream and downstream).

**Authentication:** Required

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "lot": {
      "lot_id": 10,
      "barcode": "OF2024012000010",
      "vendor_lot": null,
      "source_type": "PRODUCTION",
      "source_ref_id": 1,
      "mfg_date": "2024-01-20",
      "expiry_date": null,
      "qc_status": "PENDING",
      "status": "ACTIVE"
    },
    "item": {
      "item_id": 19,
      "sku": "FG-BREAD-WH",
      "name": "White Loaf Bread",
      "item_type": "FG"
    },
    "current_balance": [
      {
        "lot_id": 10,
        "location_id": 11,
        "qty_on_hand": "10.0000",
        "qty_reserved": "0.0000",
        "location_name": "Packaging Area"
      }
    ],
    "ledger_history": [
      {
        "ledger_id": 20,
        "ts": "2024-01-20 12:00:00.000",
        "movement_type": "PRODUCE",
        "reference_type": "PRODUCTION_ORDER",
        "reference_id": 1,
        "qty_delta": "10.0000",
        "user_name": "Line Operator 1",
        "to_location_name": "Packaging Area"
      }
    ],
    "upstream": {
      "description": "Lots consumed to produce this lot (if production)",
      "lots": [
        {
          "step_id": 1,
          "ingredient_item_id": 2,
          "lot_id": 1,
          "qty_used": "5.0200",
          "result": "PASS",
          "consumed_lot_barcode": "OF2024012000001",
          "ingredient_name": "Bread Flour"
        },
        {
          "step_id": 2,
          "ingredient_item_id": 10,
          "lot_id": 2,
          "qty_used": "0.0680",
          "consumed_lot_barcode": "OF2024012000002",
          "ingredient_name": "Instant Yeast"
        }
      ]
    },
    "downstream": {
      "description": "Products made using this lot",
      "lots": []
    },
    "dispatches": []
  }
}
```

---

## Health Check

### GET /health

Check API health status.

**Authentication:** None required

**Success Response (200):**
```json
{
  "status": "ok",
  "timestamp": "2024-01-20T10:30:00+00:00",
  "version": "1.0.0"
}
```

---

## Appendix

### Barcode Format

System-generated barcodes follow this format:
```
{PREFIX}{YYYYMMDD}{NNNNN}
```

Examples:
- `OF2024012000001` - Standard lot barcode
- `GRN2024012000001` - GRN number
- `PK2024012000001` - Picking assignment number
- `BATCH2024012000001` - Production batch ID

### Date/Time Formats

| Format | Usage |
|--------|-------|
| `YYYY-MM-DD` | Date parameters, expiry_date |
| `YYYY-MM-DD HH:MM:SS` | Timestamps in responses |
| ISO 8601 | captured_at in production |

### Decimal Precision

All quantities use `DECIMAL(18,4)` with 4 decimal places.

---

*Documentation generated for OvenFresh MMS v1.0.0*

