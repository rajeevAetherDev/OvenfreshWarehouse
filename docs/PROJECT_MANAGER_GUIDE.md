# OvenFresh MMS - Project Manager's Guide

**A plain English explanation of the system for non-technical stakeholders**

---

## Executive Summary

OvenFresh MMS (Manufacturing Management System) is a complete software solution for managing a bakery or restaurant's warehouse and production operations. It consists of:

1. **A Backend API** - The "brain" that stores and processes all data
2. **A Mobile App** - What factory staff use on Android tablets/phones
3. **A Database** - Where all information is stored permanently

The system tracks every ingredient from the moment it arrives at the loading dock, through storage, into production, and out as finished products. Everything is recorded with full traceability for food safety compliance.

---

## What the System Does

### 1. Receiving Goods (Inbound)

When a delivery truck arrives:
- Staff scan items as they come off the truck
- System creates a "Goods Received Note" (GRN)
- Each batch gets a unique barcode label
- Items go through quality inspection
- Approved items get "put away" into storage locations

**Business Value:** Know exactly what you have, when it arrived, and where it's stored.

### 2. Quality Control

Before items can be used:
- Staff inspect incoming materials
- Mark batches as PASS, FAIL, or HOLD
- Failed items cannot be used (system enforces this)
- All decisions are recorded with who made them and when

**Business Value:** Prevent bad ingredients from entering production. Full audit trail.

### 3. Inventory Management

The system maintains an accurate, real-time inventory:
- Every movement is recorded (can never be deleted)
- Know exactly what's in each location
- Track expiration dates (FEFO - First Expiry, First Out)
- Reserved quantities for orders are tracked separately

**Business Value:** Reduce waste, prevent stockouts, pass audits easily.

### 4. Production / Manufacturing

When making products:
- Recipes define exact ingredients and quantities
- System guides staff through each step
- Digital scales capture actual weights
- Tolerance checking ensures consistency
- Output products get new lot numbers linked to ingredients

**Business Value:** Consistent product quality, full ingredient traceability.

### 5. Picking & Dispatch

For orders and production:
- System generates pick lists
- Staff are guided to correct locations
- Scan to confirm picks
- Suggests oldest items first (FEFO)

**Business Value:** Faster fulfillment, fewer errors, reduced waste.

---

## Database Structure Explained

Think of the database as a set of filing cabinets. Here's what each "cabinet" contains:

### People & Access
| Table | What It Stores |
|-------|----------------|
| **users** | Staff names, usernames, passwords, and permission levels |

### Products & Organization
| Table | What It Stores |
|-------|----------------|
| **items** | All products - ingredients, packaging, finished goods |
| **categories** | Groups like "Flour", "Dairy", "Packaging" |
| **recipes** | How to make each product |
| **recipe_versions** | Different versions of recipes (like v1.0, v2.0) |
| **recipe_ingredients** | What goes into each recipe and how much |

### Warehouse Locations
| Table | What It Stores |
|-------|----------------|
| **locations** | Storage areas - shelves, bins, rooms, staging areas |
| **location_rules** | Rules like "Only dairy products in cold storage" |

### Inventory Tracking
| Table | What It Stores |
|-------|----------------|
| **lots** | Each batch of items with unique barcode, expiry, QC status |
| **inventory_balance** | Current stock levels at each location (live count) |
| **inventory_ledger** | EVERY movement ever made (permanent record) |

### Receiving
| Table | What It Stores |
|-------|----------------|
| **grn_headers** | Delivery receipts (date, truck, invoice) |
| **grn_lines** | Items on each delivery |

### Production
| Table | What It Stores |
|-------|----------------|
| **stations** | Work areas (mixing station, baking station) |
| **scales** | Digital scales connected to the system |
| **production_orders** | Batches to be made |
| **batch_consumption** | Ingredients used in each batch |
| **scale_readings** | Actual weight measurements from scales |
| **batch_outputs** | Finished products from production |

### Picking
| Table | What It Stores |
|-------|----------------|
| **picking_assignments** | Pick lists for staff |
| **picking_lines** | Individual items to pick |

### Key Design Principle: The Audit Trail

The `inventory_ledger` table is special - it can **never** be edited or deleted. Every stock movement adds a new row. This means:

- You can always trace where any ingredient came from
- You can see who did what and when
- Auditors can verify the complete history
- Mistakes are corrected by adding adjustment entries (not erasing history)

---

## API Endpoints Explained

The API is how the mobile app and any other systems communicate with the database. Think of it like a set of windows into the system, each designed for a specific task.

### Authentication (Security)
| Endpoint | What It Does |
|----------|--------------|
| `POST /v1/auth/login` | Staff log in with username/password, get a secure token |
| `GET /v1/auth/me` | Check who is currently logged in |

### Looking Up Information
| Endpoint | What It Does |
|----------|--------------|
| `GET /v1/items` | Get list of all products |
| `GET /v1/locations/tree` | Get warehouse layout as a tree structure |
| `POST /v1/scan/barcode` | Scan any barcode, get full details |
| `GET /v1/trace/lot/{id}` | Full traceability - where did this come from? |

### Receiving Goods
| Endpoint | What It Does |
|----------|--------------|
| `POST /v1/inbound/gate-receive` | Create a new delivery receipt |
| `POST /v1/inbound/qc/submit` | Record quality check results |
| `POST /v1/inbound/putaway` | Move items into storage |

### Inventory Operations
| Endpoint | What It Does |
|----------|--------------|
| `POST /v1/inventory/movements` | Record ANY stock movement |
| `GET /v1/inventory/balance` | Check current stock levels |
| `GET /v1/inventory/ledger` | View movement history |

### Picking
| Endpoint | What It Does |
|----------|--------------|
| `GET /v1/picking/assignments` | Get pick lists for a user |
| `POST /v1/picking/confirm` | Confirm items have been picked |

### Production
| Endpoint | What It Does |
|----------|--------------|
| `GET /v1/production/orders` | Get list of batches to make |
| `GET /v1/production/orders/{id}/dispense-sequence` | Get step-by-step instructions |
| `POST /v1/production/dispense/record-weight` | Record scale reading for ingredient |
| `POST /v1/production/complete` | Mark batch as finished, create output |

---

## Unit Test Results

We have written 58 automated tests that verify the system works correctly. These tests run automatically and check things like:

### Test Categories

**1. Barcode Generator Tests (10 tests)**
- Barcodes are unique
- Format is correct (prefix + date + sequence)
- Different types generate correctly (GRN, Batch, Picking)

**2. Inventory Logic Tests (16 tests)**
- Quantities calculate correctly
- Rules about lot requirements are enforced
- QC status is respected (can't use failed items)
- Expiry dates are checked properly
- Available quantity = On Hand - Reserved

**3. Production Logic Tests (18 tests)**
- Weight tolerances work correctly
- Critical ingredients trigger failures if out of range
- Non-critical ingredients show warnings but don't fail
- Supervisor override works
- Batch status transitions follow proper workflow

**4. Validation Tests (14 tests)**
- Usernames meet requirements
- Quantities are positive numbers
- Dates are valid
- Roles and permissions work correctly
- Location rules are enforced

### Test Execution Results

```
✅ 58 tests completed
✅ 149 individual checks (assertions)
✅ 0 failures
✅ Time: 0.009 seconds
```

**What This Means:**
- All core business logic works as designed
- The rules about inventory, production, and permissions are correctly implemented
- The system will behave predictably and correctly

---

## Security & Permissions

### User Roles (Highest to Lowest)

| Role | Can Do |
|------|--------|
| **Admin** | Everything - manage users, override any restriction |
| **Supervisor** | Override QC failures, manage production, all operations |
| **Operator** | Standard operations - receive, move, pick, produce |
| **Viewer** | Look at data only, no changes |

### Rules Enforced by System

1. **No Editing History** - Ledger entries cannot be changed
2. **QC Required** - Failed items cannot be used without supervisor override
3. **Lot Tracking** - Items requiring lot numbers must have them
4. **Location Rules** - System prevents putting wrong items in wrong places
5. **Tolerance Checking** - Production rejects out-of-range weights for critical ingredients

---

## Glossary of Terms

| Term | Meaning |
|------|---------|
| **GRN** | Goods Received Note - document for incoming deliveries |
| **Lot** | A batch of items with unique tracking number |
| **QC** | Quality Control - inspection process |
| **FEFO** | First Expiry, First Out - use oldest items first |
| **UOM** | Unit of Measure (KG, EA, L, etc.) |
| **SKU** | Stock Keeping Unit - product code |
| **Putaway** | Moving items from receiving to storage |
| **Ledger** | Permanent record of all transactions |
| **Tolerance** | Acceptable range (e.g., 4.9-5.1 KG for 5 KG target) |

---

## Key Benefits Summary

| Benefit | How System Delivers |
|---------|---------------------|
| **Traceability** | Complete chain from ingredient to product |
| **Accuracy** | Digital records, barcode scanning |
| **Compliance** | Audit-ready records, enforced rules |
| **Efficiency** | Guided workflows, automated suggestions |
| **Consistency** | Recipe enforcement, tolerance checking |
| **Waste Reduction** | FEFO suggestions, expiry tracking |
| **Accountability** | Every action tied to a user |

---

## Questions?

This document provides a high-level overview. For technical details:
- **API Documentation:** `/docs/API_DOCUMENTATION.md`
- **Database Schema:** `/docs/DATABASE_STRUCTURE.md`
- **Android App Guide:** `/android/README.md`

---

*Document Version: 1.0*  
*Last Updated: January 2026*

