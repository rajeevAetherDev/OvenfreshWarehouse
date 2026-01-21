<?php
/**
 * Recipes List API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$recipes = [
    [
        'recipe_id' => 1,
        'recipe_version_id' => 1,
        'name' => 'White Bread Standard',
        'version_no' => 1,
        'output_item_id' => 5,
        'output_item_name' => 'White Bread Loaf',
        'output_uom' => 'pcs',
        'standard_batch_qty' => 50,
        'category' => 'Bread',
        'is_active' => true,
        'active_version' => 1,
        'ingredient_count' => 5,
        'estimated_cost' => 25.50,
        'ingredients' => [
            ['id' => 1, 'item_id' => 1, 'item_name' => 'All Purpose Flour', 'item_sku' => 'RM001', 'target_qty' => 10, 'uom' => 'kg', 'tolerance_min' => 0.05, 'tolerance_max' => 0.05, 'sequence_no' => 1, 'available_qty' => 500],
            ['id' => 2, 'item_id' => 2, 'item_name' => 'Sugar', 'item_sku' => 'RM002', 'target_qty' => 0.5, 'uom' => 'kg', 'tolerance_min' => 0.05, 'tolerance_max' => 0.05, 'sequence_no' => 2, 'available_qty' => 200],
            ['id' => 3, 'item_id' => 8, 'item_name' => 'Yeast', 'item_sku' => 'RM004', 'target_qty' => 0.15, 'uom' => 'kg', 'tolerance_min' => 0.02, 'tolerance_max' => 0.02, 'sequence_no' => 3, 'available_qty' => 20],
            ['id' => 4, 'item_id' => 9, 'item_name' => 'Salt', 'item_sku' => 'RM005', 'target_qty' => 0.2, 'uom' => 'kg', 'tolerance_min' => 0.05, 'tolerance_max' => 0.05, 'sequence_no' => 4, 'available_qty' => 30],
            ['id' => 5, 'item_id' => 3, 'item_name' => 'Butter', 'item_sku' => 'RM003', 'target_qty' => 0.3, 'uom' => 'kg', 'tolerance_min' => 0.05, 'tolerance_max' => 0.05, 'sequence_no' => 5, 'available_qty' => 50]
        ]
    ],
    [
        'recipe_id' => 2,
        'recipe_version_id' => 2,
        'name' => 'Classic Croissant',
        'version_no' => 2,
        'output_item_id' => 6,
        'output_item_name' => 'Croissant',
        'output_uom' => 'pcs',
        'standard_batch_qty' => 24,
        'category' => 'Pastry',
        'is_active' => true,
        'active_version' => 2,
        'ingredient_count' => 6,
        'estimated_cost' => 18.75
    ]
];

echo json_encode(['success' => true, 'data' => $recipes]);

