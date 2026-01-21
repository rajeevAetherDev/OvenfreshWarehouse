-- ============================================================================
-- OvenFresh MMS - Seed Data
-- Migration 002: Initial seed data for testing
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- DEFAULT ADMIN USER (password: admin123)
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`username`, `name`, `email`, `role`, `password_hash`, `is_active`) VALUES
('admin', 'System Administrator', 'admin@ovenfresh.local', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('supervisor1', 'Production Supervisor', 'supervisor@ovenfresh.local', 'supervisor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('operator1', 'Line Operator 1', 'operator1@ovenfresh.local', 'operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- ----------------------------------------------------------------------------
-- CATEGORIES
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`name`, `description`) VALUES
('Flour & Grains', 'All types of flour, wheat, and grain products'),
('Dairy', 'Milk, butter, cream, cheese products'),
('Sweeteners', 'Sugar, honey, syrups'),
('Fats & Oils', 'Butter, oils, shortening'),
('Leavening', 'Yeast, baking powder, baking soda'),
('Flavorings', 'Vanilla, extracts, spices'),
('Eggs', 'Fresh eggs and egg products'),
('Packaging', 'Boxes, bags, labels'),
('Finished Breads', 'Finished bread products'),
('Finished Pastries', 'Finished pastry products');

-- ----------------------------------------------------------------------------
-- ITEMS
-- ----------------------------------------------------------------------------
INSERT INTO `items` (`sku`, `name`, `item_type`, `uom_base`, `lot_policy`, `category_id`, `shelf_life_days`) VALUES
-- Raw Materials
('RM-FLOUR-AP', 'All Purpose Flour', 'RM', 'KG', 'required', 1, 180),
('RM-FLOUR-BR', 'Bread Flour', 'RM', 'KG', 'required', 1, 180),
('RM-FLOUR-WW', 'Whole Wheat Flour', 'RM', 'KG', 'required', 1, 120),
('RM-SUGAR-GR', 'Granulated Sugar', 'RM', 'KG', 'required', 3, 730),
('RM-SUGAR-BR', 'Brown Sugar', 'RM', 'KG', 'required', 3, 365),
('RM-BUTTER-US', 'Unsalted Butter', 'RM', 'KG', 'required', 2, 90),
('RM-BUTTER-SA', 'Salted Butter', 'RM', 'KG', 'required', 2, 90),
('RM-MILK-WH', 'Whole Milk', 'RM', 'L', 'required', 2, 14),
('RM-CREAM-HV', 'Heavy Cream', 'RM', 'L', 'required', 2, 21),
('RM-YEAST-DRY', 'Active Dry Yeast', 'RM', 'KG', 'required', 5, 365),
('RM-YEAST-INS', 'Instant Yeast', 'RM', 'KG', 'required', 5, 365),
('RM-SALT-TBL', 'Table Salt', 'RM', 'KG', 'optional', 6, 1825),
('RM-VANILLA-EX', 'Vanilla Extract', 'RM', 'L', 'required', 6, 730),
('RM-EGGS-LG', 'Large Eggs', 'RM', 'EA', 'required', 7, 30),
('RM-BKPWD', 'Baking Powder', 'RM', 'KG', 'required', 5, 365),

-- Semi-Finished Goods
('SFG-DOUGH-WH', 'White Bread Dough', 'SFG', 'KG', 'required', 1, 1),
('SFG-DOUGH-WW', 'Whole Wheat Dough', 'SFG', 'KG', 'required', 1, 1),
('SFG-PASTRY-SH', 'Shortcrust Pastry', 'SFG', 'KG', 'required', 1, 3),

-- Finished Goods
('FG-BREAD-WH', 'White Loaf Bread', 'FG', 'EA', 'required', 9, 5),
('FG-BREAD-WW', 'Whole Wheat Loaf', 'FG', 'EA', 'required', 9, 5),
('FG-ROLL-DIN', 'Dinner Rolls (6pk)', 'FG', 'EA', 'required', 9, 3),
('FG-CROISSANT', 'Butter Croissant', 'FG', 'EA', 'required', 10, 2),
('FG-MUFFIN-BB', 'Blueberry Muffin', 'FG', 'EA', 'required', 10, 3),

-- Packaging
('PK-BOX-LG', 'Large Bread Box', 'PACK', 'EA', 'none', 8, NULL),
('PK-BOX-SM', 'Small Pastry Box', 'PACK', 'EA', 'none', 8, NULL),
('PK-BAG-BR', 'Bread Bag', 'PACK', 'EA', 'none', 8, NULL);

-- ----------------------------------------------------------------------------
-- LOCATIONS
-- ----------------------------------------------------------------------------
INSERT INTO `locations` (`code`, `name`, `location_type`, `parent_id`, `path`) VALUES
-- Main warehouse rooms
('WH-MAIN', 'Main Warehouse', 'ROOM', NULL, '/WH-MAIN'),
('WH-COLD', 'Cold Storage', 'ROOM', NULL, '/WH-COLD'),
('WH-DRY', 'Dry Storage', 'ROOM', NULL, '/WH-DRY');

-- Get IDs for parent locations
SET @wh_main = (SELECT location_id FROM locations WHERE code = 'WH-MAIN');
SET @wh_cold = (SELECT location_id FROM locations WHERE code = 'WH-COLD');
SET @wh_dry = (SELECT location_id FROM locations WHERE code = 'WH-DRY');

INSERT INTO `locations` (`code`, `name`, `location_type`, `parent_id`, `path`) VALUES
-- Dry storage shelves
('DRY-A1', 'Dry Storage Shelf A1', 'SHELF', @wh_dry, '/WH-DRY/DRY-A1'),
('DRY-A2', 'Dry Storage Shelf A2', 'SHELF', @wh_dry, '/WH-DRY/DRY-A2'),
('DRY-B1', 'Dry Storage Shelf B1', 'SHELF', @wh_dry, '/WH-DRY/DRY-B1'),

-- Cold storage shelves
('COLD-A1', 'Cold Storage Shelf A1', 'SHELF', @wh_cold, '/WH-COLD/COLD-A1'),
('COLD-A2', 'Cold Storage Shelf A2', 'SHELF', @wh_cold, '/WH-COLD/COLD-A2'),

-- Staging areas
('STG-RECV', 'Receiving Staging', 'STAGING', @wh_main, '/WH-MAIN/STG-RECV'),
('STG-PROD', 'Production Staging', 'STAGING', @wh_main, '/WH-MAIN/STG-PROD'),
('STG-SHIP', 'Shipping Staging', 'STAGING', @wh_main, '/WH-MAIN/STG-SHIP'),

-- Kitchen/Production areas
('KITCH-MIX', 'Mixing Station Area', 'KITCHEN', NULL, '/KITCH-MIX'),
('KITCH-BAKE', 'Baking Station Area', 'KITCHEN', NULL, '/KITCH-BAKE'),
('KITCH-PACK', 'Packaging Area', 'KITCHEN', NULL, '/KITCH-PACK'),

-- Dispatch
('DISP-MAIN', 'Main Dispatch Area', 'DISPATCH', NULL, '/DISP-MAIN');

-- ----------------------------------------------------------------------------
-- LOCATION RULES
-- ----------------------------------------------------------------------------
-- Cold storage only allows dairy items
INSERT INTO `location_rules` (`location_id`, `rule_type`, `category_id`, `item_id`) VALUES
((SELECT location_id FROM locations WHERE code = 'WH-COLD'), 'ALLOW', 2, NULL),
((SELECT location_id FROM locations WHERE code = 'COLD-A1'), 'ALLOW', 2, NULL),
((SELECT location_id FROM locations WHERE code = 'COLD-A2'), 'ALLOW', 2, NULL),
((SELECT location_id FROM locations WHERE code = 'COLD-A1'), 'ALLOW', 7, NULL),
((SELECT location_id FROM locations WHERE code = 'COLD-A2'), 'ALLOW', 7, NULL);

-- Dry storage allows flour, sweeteners, leavening, flavorings
INSERT INTO `location_rules` (`location_id`, `rule_type`, `category_id`, `item_id`) VALUES
((SELECT location_id FROM locations WHERE code = 'WH-DRY'), 'ALLOW', 1, NULL),
((SELECT location_id FROM locations WHERE code = 'WH-DRY'), 'ALLOW', 3, NULL),
((SELECT location_id FROM locations WHERE code = 'WH-DRY'), 'ALLOW', 5, NULL),
((SELECT location_id FROM locations WHERE code = 'WH-DRY'), 'ALLOW', 6, NULL);

-- ----------------------------------------------------------------------------
-- STATIONS
-- ----------------------------------------------------------------------------
INSERT INTO `stations` (`code`, `name`, `station_type`, `location_id`) VALUES
('MIX-01', 'Mixing Station 1', 'MIXING', (SELECT location_id FROM locations WHERE code = 'KITCH-MIX')),
('MIX-02', 'Mixing Station 2', 'MIXING', (SELECT location_id FROM locations WHERE code = 'KITCH-MIX')),
('BAKE-01', 'Oven Station 1', 'BAKING', (SELECT location_id FROM locations WHERE code = 'KITCH-BAKE')),
('BAKE-02', 'Oven Station 2', 'BAKING', (SELECT location_id FROM locations WHERE code = 'KITCH-BAKE')),
('PACK-01', 'Packaging Station 1', 'PACKAGING', (SELECT location_id FROM locations WHERE code = 'KITCH-PACK'));

-- ----------------------------------------------------------------------------
-- SCALES
-- ----------------------------------------------------------------------------
INSERT INTO `scales` (`code`, `name`, `station_id`, `capacity_kg`, `precision_g`) VALUES
('SCL-MIX-01', 'Mixing Scale 1', (SELECT station_id FROM stations WHERE code = 'MIX-01'), 50.00, 1.0000),
('SCL-MIX-02', 'Mixing Scale 2', (SELECT station_id FROM stations WHERE code = 'MIX-02'), 50.00, 1.0000),
('SCL-PREC-01', 'Precision Scale 1', (SELECT station_id FROM stations WHERE code = 'MIX-01'), 5.00, 0.1000);

-- ----------------------------------------------------------------------------
-- RECIPES
-- ----------------------------------------------------------------------------
INSERT INTO `recipes` (`code`, `name`, `output_item_id`, `description`) VALUES
('RCP-BREAD-WH', 'White Bread Recipe', (SELECT item_id FROM items WHERE sku = 'FG-BREAD-WH'), 'Standard white loaf bread'),
('RCP-BREAD-WW', 'Whole Wheat Bread Recipe', (SELECT item_id FROM items WHERE sku = 'FG-BREAD-WW'), 'Whole wheat loaf bread'),
('RCP-ROLL-DIN', 'Dinner Rolls Recipe', (SELECT item_id FROM items WHERE sku = 'FG-ROLL-DIN'), 'Soft dinner rolls - 6 pack');

-- ----------------------------------------------------------------------------
-- RECIPE VERSIONS
-- ----------------------------------------------------------------------------
INSERT INTO `recipe_versions` (`recipe_id`, `version_no`, `effective_from`, `is_active`) VALUES
((SELECT recipe_id FROM recipes WHERE code = 'RCP-BREAD-WH'), 1, '2024-01-01', 1),
((SELECT recipe_id FROM recipes WHERE code = 'RCP-BREAD-WW'), 1, '2024-01-01', 1),
((SELECT recipe_id FROM recipes WHERE code = 'RCP-ROLL-DIN'), 1, '2024-01-01', 1);

-- ----------------------------------------------------------------------------
-- RECIPE INGREDIENTS (White Bread - makes 1 loaf ~750g)
-- ----------------------------------------------------------------------------
SET @white_bread_v1 = (SELECT recipe_version_id FROM recipe_versions rv 
    JOIN recipes r ON rv.recipe_id = r.recipe_id 
    WHERE r.code = 'RCP-BREAD-WH' AND rv.version_no = 1);

INSERT INTO `recipe_ingredients` (`recipe_version_id`, `ingredient_item_id`, `target_qty`, `uom`, `tolerance_min`, `tolerance_max`, `sequence_no`, `is_critical`, `instructions`) VALUES
(@white_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-FLOUR-BR'), 0.5000, 'KG', 0.4900, 0.5100, 1, 1, 'Sift flour before adding'),
(@white_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-YEAST-INS'), 0.0070, 'KG', 0.0065, 0.0075, 2, 1, 'Instant yeast - no proofing needed'),
(@white_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-SALT-TBL'), 0.0100, 'KG', 0.0090, 0.0110, 3, 0, 'Table salt'),
(@white_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-SUGAR-GR'), 0.0250, 'KG', 0.0230, 0.0270, 4, 0, 'Granulated sugar'),
(@white_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-BUTTER-US'), 0.0300, 'KG', 0.0280, 0.0320, 5, 1, 'Softened unsalted butter'),
(@white_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-MILK-WH'), 0.1800, 'L', 0.1750, 0.1850, 6, 1, 'Warm milk (not hot)');

-- Whole Wheat Bread ingredients
SET @ww_bread_v1 = (SELECT recipe_version_id FROM recipe_versions rv 
    JOIN recipes r ON rv.recipe_id = r.recipe_id 
    WHERE r.code = 'RCP-BREAD-WW' AND rv.version_no = 1);

INSERT INTO `recipe_ingredients` (`recipe_version_id`, `ingredient_item_id`, `target_qty`, `uom`, `tolerance_min`, `tolerance_max`, `sequence_no`, `is_critical`, `instructions`) VALUES
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-FLOUR-WW'), 0.3500, 'KG', 0.3400, 0.3600, 1, 1, 'Whole wheat flour'),
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-FLOUR-BR'), 0.1500, 'KG', 0.1450, 0.1550, 2, 1, 'Bread flour for structure'),
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-YEAST-INS'), 0.0080, 'KG', 0.0075, 0.0085, 3, 1, 'Slightly more yeast for whole wheat'),
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-SALT-TBL'), 0.0100, 'KG', 0.0090, 0.0110, 4, 0, 'Table salt'),
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-SUGAR-BR'), 0.0350, 'KG', 0.0330, 0.0370, 5, 0, 'Brown sugar adds moisture'),
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-BUTTER-US'), 0.0400, 'KG', 0.0380, 0.0420, 6, 1, 'Softened butter'),
(@ww_bread_v1, (SELECT item_id FROM items WHERE sku = 'RM-MILK-WH'), 0.2000, 'L', 0.1950, 0.2050, 7, 1, 'Warm milk');

