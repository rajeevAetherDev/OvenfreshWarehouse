<?php
/**
 * Damage Records API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$records = [
    [
        'id' => 1,
        'damage_type' => 'SPILL',
        'item_name' => 'All Purpose Flour',
        'lot_barcode' => 'OF01202401100005',
        'qty' => 2.5,
        'uom' => 'kg',
        'location_name' => 'Kitchen',
        'reported_by' => 'John',
        'reason' => 'Bag tore during handling',
        'reported_at' => '2024-01-15 10:30:00'
    ],
    [
        'id' => 2,
        'damage_type' => 'EXPIRED',
        'item_name' => 'Butter',
        'lot_barcode' => 'OF03202312200012',
        'qty' => 5,
        'uom' => 'kg',
        'location_name' => 'Cold Storage',
        'reported_by' => 'Admin',
        'reason' => 'Past expiry date',
        'reported_at' => '2024-01-14 09:00:00'
    ],
    [
        'id' => 3,
        'damage_type' => 'QUALITY',
        'item_name' => 'Bread Dough',
        'lot_barcode' => 'OF04202401150001',
        'qty' => 10,
        'uom' => 'kg',
        'location_name' => 'Kitchen',
        'reported_by' => 'Chef Mike',
        'reason' => 'Failed consistency check',
        'reported_at' => '2024-01-14 14:00:00'
    ],
    [
        'id' => 4,
        'damage_type' => 'WASTAGE',
        'item_name' => 'Sugar',
        'lot_barcode' => 'OF02202401080003',
        'qty' => 0.5,
        'uom' => 'kg',
        'location_name' => 'Kitchen',
        'reported_by' => 'John',
        'reason' => 'Production trimming',
        'reported_at' => '2024-01-13 16:00:00'
    ]
];

echo json_encode(['success' => true, 'data' => $records]);

