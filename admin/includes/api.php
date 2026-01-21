<?php
/**
 * API Helper Functions
 */

function getApiUrl() {
    // Get API URL from config or use default
    return $_ENV['API_URL'] ?? 'http://localhost:8080';
}

function apiRequest($endpoint, $method = 'GET', $data = null) {
    $url = getApiUrl() . '/v1' . $endpoint;
    $token = $_SESSION['admin_token'] ?? null;
    
    $ch = curl_init($url);
    
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return ['success' => false, 'error' => ['message' => $error]];
    }
    
    $decoded = json_decode($response, true);
    return $decoded ?? ['success' => false, 'error' => ['message' => 'Invalid response']];
}

function formatDateTime($datetime) {
    if (!$datetime) return '-';
    return date('M j, Y H:i', strtotime($datetime));
}

function formatDate($date) {
    if (!$date) return '-';
    return date('M j, Y', strtotime($date));
}

function formatNumber($number, $decimals = 2) {
    return number_format((float)$number, $decimals);
}

function getStatusBadge($status) {
    $badges = [
        'ACTIVE' => 'success',
        'PASS' => 'success',
        'COMPLETED' => 'success',
        'PENDING' => 'warning',
        'IN_PROGRESS' => 'info',
        'READY' => 'info',
        'FAIL' => 'danger',
        'HOLD' => 'warning',
        'CANCELLED' => 'danger',
        'EXPIRED' => 'danger',
        'CONSUMED' => 'primary',
        'SCRAPPED' => 'danger'
    ];
    
    $class = $badges[$status] ?? 'primary';
    return "<span class=\"badge badge-{$class}\">{$status}</span>";
}

