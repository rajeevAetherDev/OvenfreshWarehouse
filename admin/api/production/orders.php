<?php
/**
 * Production Orders API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$orders = [
    [
        'order_id' => 1,
        'batch_id' => 'BATCH20240115001',
        'recipe_name' => 'White Bread Standard',
        'output_item_name' => 'White Bread Loaf',
        'planned_qty' => 100,
        'uom' => 'pcs',
        'station_name' => 'Baking Oven A',
        'status' => 'IN_PROGRESS',
        'progress' => 60,
        'started_at' => '10:30 AM',
        'created_at' => '2024-01-15 09:00:00'
    ],
    [
        'order_id' => 2,
        'batch_id' => 'BATCH20240115002',
        'recipe_name' => 'Classic Croissant',
        'output_item_name' => 'Croissant',
        'planned_qty' => 48,
        'uom' => 'pcs',
        'station_name' => 'Mixing Station 1',
        'status' => 'READY',
        'progress' => 0,
        'started_at' => null,
        'created_at' => '2024-01-15 08:00:00'
    ],
    [
        'order_id' => 3,
        'batch_id' => 'BATCH20240114003',
        'recipe_name' => 'White Bread Standard',
        'output_item_name' => 'White Bread Loaf',
        'planned_qty' => 150,
        'uom' => 'pcs',
        'station_name' => 'Baking Oven B',
        'status' => 'COMPLETED',
        'progress' => 100,
        'started_at' => 'Yesterday 7:00 AM',
        'created_at' => '2024-01-14 06:00:00'
    ]
];

echo json_encode(['success' => true, 'data' => $orders]);

