<?php
/**
 * Brands List API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data - in production, query the database
$brands = [
    ['id' => 1, 'name' => 'OvenFresh', 'code' => 'OF', 'item_count' => 45, 'is_active' => true, 'created_at' => '2024-01-15'],
    ['id' => 2, 'name' => 'Artisan Bakes', 'code' => 'AB', 'item_count' => 23, 'is_active' => true, 'created_at' => '2024-02-10'],
    ['id' => 3, 'name' => 'Sweet Delights', 'code' => 'SD', 'item_count' => 18, 'is_active' => false, 'created_at' => '2024-03-05']
];

echo json_encode(['success' => true, 'data' => $brands]);

