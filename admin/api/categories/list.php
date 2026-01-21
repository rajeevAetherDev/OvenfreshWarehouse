<?php
/**
 * Categories List API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$categories = [
    ['category_id' => 1, 'name' => 'Raw Materials', 'color' => '#4CAF50', 'icon' => 'plant', 'item_count' => 25, 'rule_count' => 3],
    ['category_id' => 2, 'name' => 'Semi-Finished', 'color' => '#FFA726', 'icon' => 'clock', 'item_count' => 15, 'rule_count' => 2],
    ['category_id' => 3, 'name' => 'Finished Goods', 'color' => '#D84315', 'icon' => 'package', 'item_count' => 30, 'rule_count' => 4],
    ['category_id' => 4, 'name' => 'Packaging', 'color' => '#2196F3', 'icon' => 'box', 'item_count' => 12, 'rule_count' => 1]
];

echo json_encode(['success' => true, 'data' => $categories]);

