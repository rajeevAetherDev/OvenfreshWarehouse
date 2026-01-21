-- ============================================================================
-- OvenFresh MMS - Factory Bakery ERP Database Schema
-- Migration 001: Initial Schema
-- PHP 7.4 / MySQL 8
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- USERS & AUTH
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NULL,
    `role` ENUM('admin', 'supervisor', 'operator', 'viewer') NOT NULL DEFAULT 'operator',
    `password_hash` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `auth_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `revoked_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_auth_tokens_user_id` (`user_id`),
    INDEX `idx_auth_tokens_expires` (`expires_at`),
    CONSTRAINT `fk_auth_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- CATEGORIES & ITEMS (MASTER DATA)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`category_id`),
    INDEX `idx_categories_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `items` (
    `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sku` VARCHAR(50) NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `item_type` ENUM('RM', 'SFG', 'FG', 'PACK') NOT NULL COMMENT 'RM=Raw Material, SFG=Semi-Finished, FG=Finished Goods, PACK=Packaging',
    `uom_base` VARCHAR(20) NOT NULL DEFAULT 'KG' COMMENT 'Base unit of measure',
    `lot_policy` ENUM('required', 'optional', 'none') NOT NULL DEFAULT 'required',
    `category_id` INT UNSIGNED NULL,
    `min_stock_qty` DECIMAL(18,4) NULL DEFAULT 0,
    `reorder_qty` DECIMAL(18,4) NULL DEFAULT 0,
    `shelf_life_days` INT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`item_id`),
    UNIQUE KEY `uk_items_sku` (`sku`),
    INDEX `idx_items_type` (`item_type`),
    INDEX `idx_items_category` (`category_id`),
    INDEX `idx_items_lot_policy` (`lot_policy`),
    INDEX `idx_items_is_active` (`is_active`),
    CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- LOCATIONS & RULES
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `locations` (
    `location_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `location_type` ENUM('ROOM', 'SHELF', 'BIN', 'STAGING', 'KITCHEN', 'DISPATCH') NOT NULL,
    `parent_id` INT UNSIGNED NULL,
    `path` VARCHAR(500) NULL COMMENT 'Materialized path for hierarchy',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`location_id`),
    UNIQUE KEY `uk_locations_code` (`code`),
    INDEX `idx_locations_type` (`location_type`),
    INDEX `idx_locations_parent` (`parent_id`),
    INDEX `idx_locations_is_active` (`is_active`),
    CONSTRAINT `fk_locations_parent` FOREIGN KEY (`parent_id`) REFERENCES `locations` (`location_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `location_rules` (
    `rule_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `location_id` INT UNSIGNED NOT NULL,
    `rule_type` ENUM('ALLOW', 'DENY') NOT NULL,
    `category_id` INT UNSIGNED NULL COMMENT 'If NULL, rule applies to item_id',
    `item_id` INT UNSIGNED NULL COMMENT 'If NULL, rule applies to category_id',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`rule_id`),
    INDEX `idx_location_rules_location` (`location_id`),
    INDEX `idx_location_rules_category` (`category_id`),
    INDEX `idx_location_rules_item` (`item_id`),
    CONSTRAINT `fk_location_rules_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_location_rules_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_location_rules_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
    CONSTRAINT `chk_location_rules_target` CHECK (`category_id` IS NOT NULL OR `item_id` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- LOTS (BATCH/LOT TRACKING)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lots` (
    `lot_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `barcode` VARCHAR(50) NOT NULL COMMENT 'System-generated unique barcode',
    `item_id` INT UNSIGNED NOT NULL,
    `source_type` ENUM('PURCHASE', 'PRODUCTION', 'TRANSFER', 'ADJUSTMENT') NOT NULL,
    `source_ref_id` INT UNSIGNED NULL COMMENT 'Reference to GRN, production batch, etc.',
    `vendor_lot` VARCHAR(100) NULL COMMENT 'Supplier batch/lot number',
    `mfg_date` DATE NULL,
    `expiry_date` DATE NULL,
    `qc_status` ENUM('PENDING', 'PASS', 'FAIL', 'HOLD') NOT NULL DEFAULT 'PENDING',
    `status` ENUM('ACTIVE', 'CONSUMED', 'SCRAPPED', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
    `qc_notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`lot_id`),
    UNIQUE KEY `uk_lots_barcode` (`barcode`),
    INDEX `idx_lots_item` (`item_id`),
    INDEX `idx_lots_source` (`source_type`, `source_ref_id`),
    INDEX `idx_lots_qc_status` (`qc_status`),
    INDEX `idx_lots_status` (`status`),
    INDEX `idx_lots_expiry` (`expiry_date`),
    INDEX `idx_lots_created` (`created_at`),
    CONSTRAINT `fk_lots_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- INVENTORY BALANCE (PROJECTION/CACHE)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inventory_balance` (
    `lot_id` INT UNSIGNED NOT NULL,
    `location_id` INT UNSIGNED NOT NULL,
    `qty_on_hand` DECIMAL(18,4) NOT NULL DEFAULT 0,
    `qty_reserved` DECIMAL(18,4) NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`lot_id`, `location_id`),
    INDEX `idx_inv_balance_location` (`location_id`),
    INDEX `idx_inv_balance_qty` (`qty_on_hand`),
    CONSTRAINT `fk_inv_balance_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`),
    CONSTRAINT `fk_inv_balance_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- INVENTORY LEDGER (APPEND-ONLY AUDIT LOG)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inventory_ledger` (
    `ledger_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ts` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) COMMENT 'High-precision timestamp',
    `user_id` INT UNSIGNED NOT NULL,
    `movement_type` ENUM('PUTAWAY', 'MOVE', 'PICK', 'DISPATCH', 'DAMAGE', 'ADJUSTMENT', 'CONSUME', 'PRODUCE') NOT NULL,
    `reference_type` VARCHAR(50) NULL COMMENT 'GRN, SO, PRODUCTION_ORDER, ADJUSTMENT, etc.',
    `reference_id` INT UNSIGNED NULL,
    `item_id` INT UNSIGNED NOT NULL,
    `lot_id` INT UNSIGNED NOT NULL,
    `from_location_id` INT UNSIGNED NULL,
    `to_location_id` INT UNSIGNED NULL,
    `qty_delta` DECIMAL(18,4) NOT NULL COMMENT 'Signed: negative=out, positive=in',
    `uom` VARCHAR(20) NOT NULL,
    `unit_cost` DECIMAL(18,4) NULL,
    `remarks` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`ledger_id`),
    INDEX `idx_ledger_ts` (`ts`),
    INDEX `idx_ledger_user` (`user_id`),
    INDEX `idx_ledger_movement` (`movement_type`),
    INDEX `idx_ledger_reference` (`reference_type`, `reference_id`),
    INDEX `idx_ledger_item` (`item_id`),
    INDEX `idx_ledger_lot` (`lot_id`),
    INDEX `idx_ledger_from_location` (`from_location_id`),
    INDEX `idx_ledger_to_location` (`to_location_id`),
    INDEX `idx_ledger_created` (`created_at`),
    CONSTRAINT `fk_ledger_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_ledger_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
    CONSTRAINT `fk_ledger_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`),
    CONSTRAINT `fk_ledger_from_location` FOREIGN KEY (`from_location_id`) REFERENCES `locations` (`location_id`),
    CONSTRAINT `fk_ledger_to_location` FOREIGN KEY (`to_location_id`) REFERENCES `locations` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- GRN (GOODS RECEIVED NOTES) - INBOUND
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `grn_headers` (
    `grn_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `grn_number` VARCHAR(50) NOT NULL,
    `po_id` INT UNSIGNED NULL COMMENT 'Reference to purchase order if applicable',
    `vendor_id` INT UNSIGNED NULL,
    `vehicle_no` VARCHAR(50) NULL,
    `invoice_no` VARCHAR(100) NULL,
    `received_by` INT UNSIGNED NOT NULL,
    `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('DRAFT', 'PENDING_QC', 'QC_DONE', 'PUTAWAY_DONE', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
    `remarks` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`grn_id`),
    UNIQUE KEY `uk_grn_number` (`grn_number`),
    INDEX `idx_grn_status` (`status`),
    INDEX `idx_grn_received_at` (`received_at`),
    CONSTRAINT `fk_grn_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `grn_lines` (
    `line_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `grn_id` INT UNSIGNED NOT NULL,
    `item_id` INT UNSIGNED NOT NULL,
    `expected_qty` DECIMAL(18,4) NULL,
    `received_qty` DECIMAL(18,4) NULL,
    `qc_pass_qty` DECIMAL(18,4) NULL,
    `qc_fail_qty` DECIMAL(18,4) NULL,
    `putaway_qty` DECIMAL(18,4) NULL DEFAULT 0,
    `uom` VARCHAR(20) NOT NULL,
    `vendor_lot` VARCHAR(100) NULL,
    `expiry_date` DATE NULL,
    `qc_notes` TEXT NULL,
    `lot_id` INT UNSIGNED NULL COMMENT 'Created lot reference after putaway',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`line_id`),
    INDEX `idx_grn_lines_grn` (`grn_id`),
    INDEX `idx_grn_lines_item` (`item_id`),
    INDEX `idx_grn_lines_lot` (`lot_id`),
    CONSTRAINT `fk_grn_lines_grn` FOREIGN KEY (`grn_id`) REFERENCES `grn_headers` (`grn_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_grn_lines_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
    CONSTRAINT `fk_grn_lines_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- RECIPES & VERSIONS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recipes` (
    `recipe_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `output_item_id` INT UNSIGNED NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`recipe_id`),
    UNIQUE KEY `uk_recipes_code` (`code`),
    INDEX `idx_recipes_output_item` (`output_item_id`),
    CONSTRAINT `fk_recipes_output_item` FOREIGN KEY (`output_item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `recipe_versions` (
    `recipe_version_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipe_id` INT UNSIGNED NOT NULL,
    `version_no` INT UNSIGNED NOT NULL DEFAULT 1,
    `effective_from` DATE NOT NULL,
    `effective_to` DATE NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `approved_by` INT UNSIGNED NULL,
    `approved_at` DATETIME NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`recipe_version_id`),
    UNIQUE KEY `uk_recipe_version` (`recipe_id`, `version_no`),
    INDEX `idx_recipe_versions_active` (`recipe_id`, `is_active`),
    INDEX `idx_recipe_versions_effective` (`effective_from`, `effective_to`),
    CONSTRAINT `fk_recipe_versions_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`recipe_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `recipe_ingredients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipe_version_id` INT UNSIGNED NOT NULL,
    `ingredient_item_id` INT UNSIGNED NOT NULL,
    `target_qty` DECIMAL(18,4) NOT NULL,
    `uom` VARCHAR(20) NOT NULL,
    `tolerance_min` DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Minimum acceptable qty',
    `tolerance_max` DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Maximum acceptable qty',
    `sequence_no` INT UNSIGNED NOT NULL COMMENT 'Order of dispensing',
    `is_critical` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Critical ingredients fail batch if out of tolerance',
    `instructions` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_recipe_ingredient_seq` (`recipe_version_id`, `sequence_no`),
    INDEX `idx_recipe_ingredients_item` (`ingredient_item_id`),
    CONSTRAINT `fk_recipe_ingredients_version` FOREIGN KEY (`recipe_version_id`) REFERENCES `recipe_versions` (`recipe_version_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recipe_ingredients_item` FOREIGN KEY (`ingredient_item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- PRODUCTION ORDERS & STATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stations` (
    `station_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `station_type` ENUM('MIXING', 'BAKING', 'PACKAGING', 'GENERAL') NOT NULL DEFAULT 'GENERAL',
    `location_id` INT UNSIGNED NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`station_id`),
    UNIQUE KEY `uk_stations_code` (`code`),
    CONSTRAINT `fk_stations_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scales` (
    `scale_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `station_id` INT UNSIGNED NULL,
    `ip_address` VARCHAR(50) NULL,
    `port` INT NULL,
    `protocol` VARCHAR(50) NULL,
    `capacity_kg` DECIMAL(10,2) NULL,
    `precision_g` DECIMAL(10,4) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_calibration` DATE NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`scale_id`),
    UNIQUE KEY `uk_scales_code` (`code`),
    CONSTRAINT `fk_scales_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `production_orders` (
    `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` VARCHAR(50) NOT NULL COMMENT 'Unique batch identifier',
    `recipe_version_id` INT UNSIGNED NOT NULL,
    `planned_qty` DECIMAL(18,4) NOT NULL,
    `actual_qty` DECIMAL(18,4) NULL,
    `uom` VARCHAR(20) NOT NULL,
    `status` ENUM('DRAFT', 'READY', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'DRAFT',
    `priority` INT UNSIGNED NOT NULL DEFAULT 5,
    `station_id` INT UNSIGNED NULL,
    `planned_start` DATETIME NULL,
    `actual_start` DATETIME NULL,
    `actual_end` DATETIME NULL,
    `started_by` INT UNSIGNED NULL,
    `completed_by` INT UNSIGNED NULL,
    `remarks` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`order_id`),
    UNIQUE KEY `uk_production_batch` (`batch_id`),
    INDEX `idx_production_status` (`status`),
    INDEX `idx_production_station` (`station_id`),
    INDEX `idx_production_recipe` (`recipe_version_id`),
    INDEX `idx_production_planned_start` (`planned_start`),
    CONSTRAINT `fk_production_recipe` FOREIGN KEY (`recipe_version_id`) REFERENCES `recipe_versions` (`recipe_version_id`),
    CONSTRAINT `fk_production_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- BATCH CONSUMPTION & SCALE READINGS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `batch_consumption` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` VARCHAR(50) NOT NULL,
    `step_id` INT UNSIGNED NOT NULL COMMENT 'Corresponds to sequence_no in recipe_ingredients',
    `ingredient_item_id` INT UNSIGNED NOT NULL,
    `lot_id` INT UNSIGNED NOT NULL,
    `location_id` INT UNSIGNED NULL COMMENT 'Source location',
    `qty_used` DECIMAL(18,4) NOT NULL,
    `uom` VARCHAR(20) NOT NULL,
    `result` ENUM('PASS', 'FAIL', 'OVERRIDE') NOT NULL,
    `override_by` INT UNSIGNED NULL,
    `override_reason` TEXT NULL,
    `captured_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_batch_consumption_batch` (`batch_id`),
    INDEX `idx_batch_consumption_step` (`batch_id`, `step_id`),
    INDEX `idx_batch_consumption_lot` (`lot_id`),
    INDEX `idx_batch_consumption_item` (`ingredient_item_id`),
    CONSTRAINT `fk_batch_consumption_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`),
    CONSTRAINT `fk_batch_consumption_item` FOREIGN KEY (`ingredient_item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scale_readings` (
    `reading_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` VARCHAR(50) NOT NULL,
    `step_id` INT UNSIGNED NOT NULL,
    `scale_id` INT UNSIGNED NOT NULL,
    `lot_id` INT UNSIGNED NULL,
    `weight` DECIMAL(18,4) NOT NULL,
    `uom` VARCHAR(20) NOT NULL DEFAULT 'KG',
    `tare_weight` DECIMAL(18,4) NULL,
    `net_weight` DECIMAL(18,4) NULL,
    `captured_at` DATETIME NOT NULL,
    `raw_payload` TEXT NULL COMMENT 'Raw data from scale device',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`reading_id`),
    INDEX `idx_scale_readings_batch` (`batch_id`),
    INDEX `idx_scale_readings_step` (`batch_id`, `step_id`),
    INDEX `idx_scale_readings_scale` (`scale_id`),
    INDEX `idx_scale_readings_lot` (`lot_id`),
    CONSTRAINT `fk_scale_readings_scale` FOREIGN KEY (`scale_id`) REFERENCES `scales` (`scale_id`),
    CONSTRAINT `fk_scale_readings_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `batch_outputs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` VARCHAR(50) NOT NULL,
    `output_item_id` INT UNSIGNED NOT NULL,
    `produced_lot_id` INT UNSIGNED NOT NULL,
    `qty_produced` DECIMAL(18,4) NOT NULL,
    `uom` VARCHAR(20) NOT NULL,
    `to_location_id` INT UNSIGNED NOT NULL,
    `yield_weight` DECIMAL(18,4) NULL,
    `yield_uom` VARCHAR(20) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_batch_outputs_batch` (`batch_id`),
    INDEX `idx_batch_outputs_item` (`output_item_id`),
    INDEX `idx_batch_outputs_lot` (`produced_lot_id`),
    CONSTRAINT `fk_batch_outputs_item` FOREIGN KEY (`output_item_id`) REFERENCES `items` (`item_id`),
    CONSTRAINT `fk_batch_outputs_lot` FOREIGN KEY (`produced_lot_id`) REFERENCES `lots` (`lot_id`),
    CONSTRAINT `fk_batch_outputs_location` FOREIGN KEY (`to_location_id`) REFERENCES `locations` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- PICKING ASSIGNMENTS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `picking_assignments` (
    `assignment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_no` VARCHAR(50) NOT NULL,
    `reference_type` VARCHAR(50) NULL COMMENT 'SALES_ORDER, PRODUCTION_ORDER, TRANSFER',
    `reference_id` INT UNSIGNED NULL,
    `assigned_to` INT UNSIGNED NULL,
    `priority` INT UNSIGNED NOT NULL DEFAULT 5,
    `status` ENUM('PENDING', 'ASSIGNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    `due_at` DATETIME NULL,
    `started_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `remarks` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`assignment_id`),
    UNIQUE KEY `uk_picking_assignment_no` (`assignment_no`),
    INDEX `idx_picking_status` (`status`),
    INDEX `idx_picking_assigned_to` (`assigned_to`),
    INDEX `idx_picking_due` (`due_at`),
    CONSTRAINT `fk_picking_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `picking_lines` (
    `line_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_id` INT UNSIGNED NOT NULL,
    `item_id` INT UNSIGNED NOT NULL,
    `lot_id` INT UNSIGNED NULL COMMENT 'Suggested lot',
    `from_location_id` INT UNSIGNED NOT NULL,
    `to_location_id` INT UNSIGNED NOT NULL,
    `requested_qty` DECIMAL(18,4) NOT NULL,
    `picked_qty` DECIMAL(18,4) NULL DEFAULT 0,
    `uom` VARCHAR(20) NOT NULL,
    `status` ENUM('PENDING', 'PARTIAL', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    `picked_lot_id` INT UNSIGNED NULL COMMENT 'Actually picked lot',
    `picked_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`line_id`),
    INDEX `idx_picking_lines_assignment` (`assignment_id`),
    INDEX `idx_picking_lines_item` (`item_id`),
    INDEX `idx_picking_lines_lot` (`lot_id`),
    INDEX `idx_picking_lines_from_loc` (`from_location_id`),
    CONSTRAINT `fk_picking_lines_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `picking_assignments` (`assignment_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_picking_lines_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
    CONSTRAINT `fk_picking_lines_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`),
    CONSTRAINT `fk_picking_lines_from` FOREIGN KEY (`from_location_id`) REFERENCES `locations` (`location_id`),
    CONSTRAINT `fk_picking_lines_to` FOREIGN KEY (`to_location_id`) REFERENCES `locations` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- BARCODE SEQUENCE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `barcode_sequences` (
    `prefix` VARCHAR(20) NOT NULL,
    `current_seq` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initialize default barcode prefix
INSERT INTO `barcode_sequences` (`prefix`, `current_seq`) VALUES ('OF', 0) ON DUPLICATE KEY UPDATE `prefix` = `prefix`;

-- ----------------------------------------------------------------------------
-- QC OVERRIDE LOG (AUDIT)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `qc_override_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lot_id` INT UNSIGNED NOT NULL,
    `override_by` INT UNSIGNED NOT NULL,
    `from_status` ENUM('PENDING', 'PASS', 'FAIL', 'HOLD') NOT NULL,
    `to_status` ENUM('PENDING', 'PASS', 'FAIL', 'HOLD') NOT NULL,
    `reason` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_qc_override_lot` (`lot_id`),
    CONSTRAINT `fk_qc_override_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`lot_id`),
    CONSTRAINT `fk_qc_override_user` FOREIGN KEY (`override_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

