<?php
$user = $_SESSION['admin_user'] ?? null;
$initials = $user ? strtoupper(substr($user['name'], 0, 2)) : 'AD';
?>
<header class="header">
    <div class="header-left">
        <div class="header-title">
            <h2><?= $pageTitle ?></h2>
            <p><?= date('l, F j, Y') ?></p>
        </div>
    </div>
    
    <div class="header-right">
        <div class="header-search">
            <i class="ti ti-search"></i>
            <input type="text" placeholder="Search..." @keyup.enter="globalSearch($event.target.value)">
        </div>
        
        <button class="btn-icon" title="Notifications" @click="toggleNotifications()">
            <i class="ti ti-bell"></i>
        </button>
        
        <button class="btn-icon" title="Refresh" @click="refreshData()">
            <i class="ti ti-refresh"></i>
        </button>
        
        <div class="user-menu" x-data="{ open: false }" @click="open = !open">
            <div class="user-info">
                <div class="name"><?= htmlspecialchars($user['name'] ?? 'Admin') ?></div>
                <div class="role"><?= htmlspecialchars(ucfirst($user['role'] ?? 'admin')) ?></div>
            </div>
            <div class="user-avatar"><?= $initials ?></div>
            
            <div x-show="open" @click.away="open = false" 
                 style="position:absolute;top:60px;right:24px;background:white;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);padding:8px 0;min-width:150px;z-index:100;">
                <a href="index.php?page=settings" style="display:block;padding:8px 16px;color:#333;">
                    <i class="ti ti-settings"></i> Settings
                </a>
                <a href="logout.php" style="display:block;padding:8px 16px;color:#333;">
                    <i class="ti ti-logout"></i> Logout
                </a>
            </div>
        </div>
    </div>
</header>

