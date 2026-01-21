<?php
/**
 * Users List API
 */
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_token'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized']]);
    exit;
}

// Demo data
$users = [
    ['id' => 1, 'name' => 'Admin User', 'username' => 'admin', 'email' => 'admin@ovenfresh.com', 'role' => 'admin', 'station_name' => null, 'is_active' => true, 'last_login' => 'Today, 9:00 AM'],
    ['id' => 2, 'name' => 'John Smith', 'username' => 'john', 'email' => 'john@ovenfresh.com', 'role' => 'receiver', 'station_name' => null, 'is_active' => true, 'last_login' => 'Today, 8:30 AM'],
    ['id' => 3, 'name' => 'Chef Mike', 'username' => 'chefmike', 'email' => 'mike@ovenfresh.com', 'role' => 'chef', 'station_name' => 'Baking Oven A', 'is_active' => true, 'last_login' => 'Today, 7:00 AM'],
    ['id' => 4, 'name' => 'Sarah QC', 'username' => 'sarahqc', 'email' => 'sarah@ovenfresh.com', 'role' => 'qc_inspector', 'station_name' => null, 'is_active' => true, 'last_login' => 'Yesterday'],
    ['id' => 5, 'name' => 'Tom Picker', 'username' => 'tom', 'email' => 'tom@ovenfresh.com', 'role' => 'picker', 'station_name' => null, 'is_active' => true, 'last_login' => 'Today, 10:00 AM'],
    ['id' => 6, 'name' => 'Jane Supervisor', 'username' => 'jane', 'email' => 'jane@ovenfresh.com', 'role' => 'supervisor', 'station_name' => null, 'is_active' => true, 'last_login' => 'Today, 8:00 AM']
];

echo json_encode(['success' => true, 'data' => $users]);

