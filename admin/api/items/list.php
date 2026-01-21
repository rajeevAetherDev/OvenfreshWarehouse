<?php
/**
 * Items List API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$items = [
    ['item_id' => 1, 'name' => 'All Purpose Flour', 'sku' => 'RM001', 'item_type' => 'RM', 'category_id' => 1, 'category_name' => 'Raw Materials', 'uom_base' => 'kg', 'lot_policy' => 'required', 'is_active' => true, 'total_stock' => 500],
    ['item_id' => 2, 'name' => 'Sugar', 'sku' => 'RM002', 'item_type' => 'RM', 'category_id' => 1, 'category_name' => 'Raw Materials', 'uom_base' => 'kg', 'lot_policy' => 'required', 'is_active' => true, 'total_stock' => 200],
    ['item_id' => 3, 'name' => 'Butter', 'sku' => 'RM003', 'item_type' => 'RM', 'category_id' => 1, 'category_name' => 'Raw Materials', 'uom_base' => 'kg', 'lot_policy' => 'required', 'is_active' => true, 'total_stock' => 50],
    ['item_id' => 4, 'name' => 'Bread Dough', 'sku' => 'SFG001', 'item_type' => 'SFG', 'category_id' => 2, 'category_name' => 'Semi-Finished', 'uom_base' => 'kg', 'lot_policy' => 'required', 'is_active' => true, 'total_stock' => 100],
    ['item_id' => 5, 'name' => 'White Bread Loaf', 'sku' => 'FG001', 'item_type' => 'FG', 'category_id' => 3, 'category_name' => 'Finished Goods', 'uom_base' => 'pcs', 'lot_policy' => 'required', 'is_active' => true, 'total_stock' => 150],
    ['item_id' => 6, 'name' => 'Croissant', 'sku' => 'FG002', 'item_type' => 'FG', 'category_id' => 3, 'category_name' => 'Finished Goods', 'uom_base' => 'pcs', 'lot_policy' => 'required', 'is_active' => true, 'total_stock' => 80],
    ['item_id' => 7, 'name' => 'Paper Bag Small', 'sku' => 'PK001', 'item_type' => 'PACK', 'category_id' => 4, 'category_name' => 'Packaging', 'uom_base' => 'pcs', 'lot_policy' => 'none', 'is_active' => true, 'total_stock' => 1000]
];

echo json_encode(['success' => true, 'data' => $items]);

