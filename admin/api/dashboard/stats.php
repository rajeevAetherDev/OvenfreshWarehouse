<?php
/**
 * Dashboard Statistics API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Get specific metric if requested
$metric = $_GET['metric'] ?? null;

try {
    // In production, these would query the actual database
    $stats = [
        'totalItems' => 156,
        'totalLots' => 342,
        'expiringSoon' => 12,
        'activeProduction' => 3,
        'activeOrders' => 5,
        'pendingQC' => 2,
        'lowStockItems' => 8,
        'todayMovements' => 47,
        'todayProduced' => 250,
        'total_items' => 156
    ];
    
    if ($metric && isset($stats[$metric])) {
        echo json_encode(['success' => true, 'value' => $stats[$metric]]);
    } else {
        echo json_encode(['success' => true, 'data' => $stats]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => ['message' => $e->getMessage()]]);
}

