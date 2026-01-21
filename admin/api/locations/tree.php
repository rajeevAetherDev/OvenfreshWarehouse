<?php
/**
 * Locations Tree API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data with hierarchy
$locations = [
    [
        'location_id' => 1,
        'name' => 'Cold Storage',
        'location_type' => 'ROOM',
        'is_active' => true,
        'expanded' => true,
        'children' => [
            ['location_id' => 2, 'name' => 'Shelf A1', 'location_type' => 'SHELF', 'is_active' => true, 'children' => []],
            ['location_id' => 3, 'name' => 'Shelf A2', 'location_type' => 'SHELF', 'is_active' => true, 'children' => []]
        ]
    ],
    [
        'location_id' => 4,
        'name' => 'Dry Storage',
        'location_type' => 'ROOM',
        'is_active' => true,
        'expanded' => false,
        'children' => [
            ['location_id' => 5, 'name' => 'Shelf B1', 'location_type' => 'SHELF', 'is_active' => true, 'children' => []]
        ]
    ],
    ['location_id' => 6, 'name' => 'Kitchen', 'location_type' => 'KITCHEN', 'is_active' => true, 'children' => []],
    ['location_id' => 7, 'name' => 'Dispatch Area', 'location_type' => 'DISPATCH', 'is_active' => true, 'children' => []]
];

echo json_encode(['success' => true, 'data' => $locations]);

