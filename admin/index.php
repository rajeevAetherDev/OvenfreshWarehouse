<?php
/**
 * OvenFresh MMS Admin Dashboard
 * Lightweight LAMP-compatible admin interface
 */

session_start();

// Check if logged in
if (!isset($_SESSION['admin_token'])) {
    header('Location: login.php');
    exit;
}

$page = $_GET['page'] ?? 'dashboard';
$section = $_GET['section'] ?? null;

// Valid pages
$validPages = [
    'dashboard', 'factory', 'brands', 'locations', 'items', 'categories', 'recipes', 
    'production', 'damage', 'reports', 'audit', 'users', 'hardware', 'settings'
];

if (!in_array($page, $validPages)) {
    $page = 'dashboard';
}

$pageTitle = ucfirst($page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - OvenFresh Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
</head>
<body x-data="app()" x-init="init()">
    <div class="layout">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <?php include 'includes/header.php'; ?>
            
            <!-- Page Content -->
            <div class="page-content">
                <?php 
                $pageFile = "pages/{$page}.php";
                if (file_exists($pageFile)) {
                    include $pageFile;
                } else {
                    echo '<div class="card"><p>Page not found.</p></div>';
                }
                ?>
            </div>
        </main>
    </div>
    
    <!-- Toast Notifications -->
    <div id="toast-container" class="toast-container"></div>
    
    <!-- Modal Container -->
    <div x-show="modal.show" class="modal-overlay" x-cloak @click.self="closeModal()">
        <div class="modal" :class="modal.size">
            <div class="modal-header">
                <h3 x-text="modal.title"></h3>
                <button class="btn-icon" @click="closeModal()">
                    <i class="ti ti-x"></i>
                </button>
            </div>
            <div class="modal-body" x-html="modal.content"></div>
        </div>
    </div>
    
    <script src="assets/js/app.js"></script>
</body>
</html>

