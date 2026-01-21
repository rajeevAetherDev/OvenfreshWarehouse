<?php
/**
 * Location Rules API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$rules = [
    ['rule_id' => 1, 'location_name' => 'Cold Storage', 'rule_type' => 'ALLOW', 'category_name' => 'Dairy', 'item_name' => null],
    ['rule_id' => 2, 'location_name' => 'Cold Storage', 'rule_type' => 'ALLOW', 'category_name' => 'Fresh Produce', 'item_name' => null],
    ['rule_id' => 3, 'location_name' => 'Dry Storage', 'rule_type' => 'DENY', 'category_name' => 'Dairy', 'item_name' => null],
    ['rule_id' => 4, 'location_name' => 'Dispatch', 'rule_type' => 'ALLOW', 'category_name' => 'Finished Goods', 'item_name' => null]
];

echo json_encode(['success' => true, 'data' => $rules]);

