<?php
/**
 * Factory Floor Live Data API
 * Returns real-time status of all zones
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// In production, these would query actual database and IoT sensors
$data = [
    'timestamp' => date('Y-m-d H:i:s'),
    
    'stats' => [
        'productionToday' => rand(100, 200),
        'receivedToday' => rand(300, 600),
        'dispatchedToday' => rand(50, 150),
        'damageToday' => rand(0, 5),
        'activeStaff' => rand(5, 12)
    ],
    
    'zones' => [
        'receiving' => [
            'items' => rand(5, 20),
            'active' => rand(0, 1) === 1,
            'activity' => 'Unloading delivery'
        ],
        'qc' => [
            'items' => rand(2, 10),
            'pending' => rand(1, 5),
            'active' => false
        ],
        'coldStorage' => [
            'items' => rand(40, 60),
            'temp' => '4°C',
            'shelves' => [
                ['id' => 'A1', 'fill' => rand(20, 100)],
                ['id' => 'A2', 'fill' => rand(20, 100)],
                ['id' => 'A3', 'fill' => rand(20, 100)],
                ['id' => 'A4', 'fill' => rand(20, 100)],
                ['id' => 'B1', 'fill' => rand(20, 100)],
                ['id' => 'B2', 'fill' => rand(20, 100)],
                ['id' => 'B3', 'fill' => rand(20, 100)],
                ['id' => 'B4', 'fill' => rand(20, 100)]
            ]
        ],
        'freezer' => [
            'items' => rand(10, 25),
            'temp' => '-18°C',
            'shelves' => [
                ['id' => 'F1', 'fill' => rand(30, 90)],
                ['id' => 'F2', 'fill' => rand(30, 90)],
                ['id' => 'F3', 'fill' => rand(30, 90)]
            ]
        ],
        'dryStorage' => [
            'items' => rand(50, 80),
            'shelves' => [
                ['id' => 'D1', 'fill' => rand(30, 100)],
                ['id' => 'D2', 'fill' => rand(30, 100)],
                ['id' => 'D3', 'fill' => rand(30, 100)],
                ['id' => 'D4', 'fill' => rand(30, 100)]
            ]
        ],
        'kitchen' => [
            'producing' => true,
            'unitsProduced' => rand(100, 200),
            'stations' => [
                ['id' => 1, 'name' => 'Mixer 1', 'active' => true, 'progress' => rand(0, 100)],
                ['id' => 2, 'name' => 'Oven A', 'active' => true, 'progress' => rand(0, 100)],
                ['id' => 3, 'name' => 'Oven B', 'active' => rand(0, 1) === 1, 'progress' => rand(0, 100)],
                ['id' => 4, 'name' => 'Packing', 'active' => false, 'progress' => 0]
            ]
        ],
        'dispatch' => [
            'items' => rand(20, 50),
            'lanes' => [
                ['id' => 1, 'orders' => rand(5, 15), 'status' => 'loading'],
                ['id' => 2, 'orders' => rand(0, 10), 'status' => 'ready'],
                ['id' => 3, 'orders' => 0, 'status' => 'empty']
            ]
        ]
    ],
    
    'events' => [
        [
            'id' => uniqid(),
            'type' => 'production',
            'icon' => 'ti-check',
            'title' => 'Batch Completed',
            'detail' => 'White Bread #' . rand(300, 400),
            'time' => rand(1, 5) . ' min ago'
        ],
        [
            'id' => uniqid(),
            'type' => 'receiving',
            'icon' => 'ti-truck',
            'title' => 'Delivery Arrived',
            'detail' => 'Supplier ' . chr(rand(65, 70)),
            'time' => rand(5, 15) . ' min ago'
        ]
    ],
    
    'alerts' => [
        // Temperature alerts, low stock, etc.
    ]
];

echo json_encode(['success' => true, 'data' => $data]);

