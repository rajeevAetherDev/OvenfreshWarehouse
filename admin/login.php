<?php
/**
 * Admin Login Page
 */
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Call the API to authenticate
    $apiUrl = 'http://localhost:8080/v1/auth/login';
    
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'username' => $username,
            'password' => $password
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        
        if ($data['success'] && isset($data['user'])) {
            // Check if admin or supervisor
            if (in_array($data['user']['role'], ['admin', 'supervisor'])) {
                $_SESSION['admin_token'] = $data['token'];
                $_SESSION['admin_user'] = $data['user'];
                $_SESSION['token_expires'] = $data['expires_at'];
                
                header('Location: index.php');
                exit;
            } else {
                $error = 'Access denied. Admin or supervisor role required.';
            }
        } else {
            $error = $data['error']['message'] ?? 'Login failed';
        }
    } else {
        $error = 'Unable to connect to server. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - OvenFresh Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">🍞</div>
                <h1>OvenFresh</h1>
                <p>Admin Dashboard</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus
                           placeholder="Enter username">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Enter password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    Sign In
                </button>
            </form>
            
            <div class="login-footer">
                <small>OvenFresh MMS v1.0</small>
            </div>
        </div>
    </div>
</body>
</html>

