<?php
$role = $_SESSION['role'] ?? 'customer';
$unread_count = 0;
$notifications = [];
if (isset($_SESSION['user_id']) && isset($conn)) {
    // Include notification engine to check for reminders
    require_once 'notification_engine.php';

    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();
    
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt_count->execute([$_SESSION['user_id']]);
    $unread_count = $stmt_count->fetchColumn();
}
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">Auto<span>Workshop</span></div>
    </div>
    <div class="sidebar-menu">
        <?php if ($role === 'admin'): ?>
            <a href="../admin/dashboard.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../admin/customers.php" class="menu-item"><i class="fas fa-users"></i> Customers</a>
            <a href="../admin/vehicles.php" class="menu-item"><i class="fas fa-car"></i> Vehicles</a>
            <a href="../admin/services.php" class="menu-item"><i class="fas fa-tools"></i> Services</a>
            <a href="../admin/invoices.php" class="menu-item"><i class="fas fa-file-invoice-dollar"></i> Billing</a>
        <?php else: ?>
            <a href="../customer/dashboard.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../customer/my_vehicles.php" class="menu-item"><i class="fas fa-car"></i> My Vehicles</a>
            <a href="../customer/add_vehicle.php" class="menu-item"><i class="fas fa-plus-circle"></i> Add Vehicle</a>
            <a href="../customer/my_services.php" class="menu-item"><i class="fas fa-tools"></i> Service History</a>
            <a href="../customer/profile.php" class="menu-item"><i class="fas fa-user"></i> My Profile</a>
        <?php endif; ?>
        
        <a href="../logout.php" class="menu-item" style="margin-top: 1.5rem; color: #ef4444; border-top: 1px solid rgba(148, 163, 184, 0.2); padding-top: 1rem;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</aside>

<main class="main-content">
    <nav class="top-navbar">
        <div>
            <button class="btn btn-secondary d-md-none" id="sidebarToggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        </div>
        <div style="display: flex; align-items: center; gap: 1.5rem;">
            
            <!-- Dark Mode Toggle -->
            <div class="theme-toggle" onclick="toggleTheme()" title="Toggle Dark Mode"></div>

            <!-- Notification Bell -->
            <div class="notif-wrapper" style="position: relative; cursor: pointer;" onclick="toggleNotifications(event)">
                <i class="fas fa-bell <?php echo $unread_count > 0 ? 'bell-unread' : ''; ?>" style="font-size: 1.25rem; color: var(--text-secondary); transition: var(--transition-fast);"></i>
                <?php if ($unread_count > 0): ?>
                    <span id="notifBadge" style="position: absolute; top: -5px; right: -5px; background: var(--error); color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 2px solid var(--bg-card); box-sizing: content-box;"><?php echo $unread_count; ?></span>
                <?php endif; ?>
                
                <!-- Notifications Dropdown -->
                <div id="notifDropdown" class="dropdown-panel d-none" style="position: absolute; right: -10px; top: 150%; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); width: 320px; box-shadow: var(--shadow-glass); z-index: 100; cursor: default; backdrop-filter: blur(16px);" onclick="event.stopPropagation()">
                    <div style="padding: 1rem; border-bottom: 1px solid var(--border-color); font-weight: 600; display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--text-primary);">Notifications</span>
                        <?php if($unread_count > 0): ?>
                        <span id="markReadBtn" style="font-size: 0.8rem; color: var(--primary); cursor: pointer; font-weight: 500;" onclick="markAllRead()">Mark all read</span>
                        <?php endif; ?>
                    </div>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php if (empty($notifications)): ?>
                            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-muted); font-size: 0.9rem;">
                                <i class="fas fa-bell-slash mb-2" style="font-size: 1.5rem; opacity: 0.5;"></i><br>
                                No notifications yet.
                            </div>
                        <?php else: ?>
                            <?php foreach($notifications as $notif): ?>
                                <div class="notif-item" onclick="window.location.href='../<?php echo $role; ?>/notifications.php'" style="padding: 1rem; border-bottom: 1px solid var(--border-color); background: <?php echo $notif['is_read'] ? 'transparent' : 'var(--primary-light)'; ?>; transition: var(--transition-fast); cursor: pointer;" onmouseover="this.style.background='var(--primary-light)'" onmouseout="this.style.background='<?php echo $notif['is_read'] ? 'transparent' : 'var(--primary-light)'; ?>'">
                                    <p style="font-size: 0.85rem; color: var(--text-primary); margin-bottom: 0.25rem; font-family: var(--font-body);"><?php echo htmlspecialchars($notif['message']); ?></p>
                                    <small style="color: var(--text-muted); font-size: 0.75rem;"><i class="far fa-clock"></i> <?php echo date('M d, g:i A', strtotime($notif['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div style="padding: 0.75rem; border-top: 1px solid var(--border-color); text-align: center;">
                        <a href="../<?php echo $role; ?>/notifications.php" style="font-size: 0.85rem; color: var(--primary); text-decoration: none; font-weight: 500;">View All Notifications</a>
                    </div>
                </div>
            </div>

            <!-- User Profile -->
            <div class="user-profile" onclick="toggleUserMenu(event)">
                <div class="user-avatar">
                    <?php if(isset($_SESSION['profile_photo']) && $_SESSION['profile_photo']): ?>
                        <img src="../uploads/<?php echo $_SESSION['profile_photo']; ?>" alt="Profile">
                    <?php else: ?>
                        <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div style="position: relative;">
                    <span style="font-weight: 600; font-size: 0.875rem; color: var(--text-primary);"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
                    <div id="userDropdown" class="dropdown-panel d-none" style="position: absolute; right: 0; top: 100%; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.5rem; min-width: 160px; box-shadow: var(--shadow-glass); z-index: 100; backdrop-filter: blur(16px); margin-top: 10px;">
                        <?php if ($role === 'admin'): ?>
                            <a href="../admin/update_admin.php" style="display: block; color: var(--text-primary); padding: 0.6rem 1rem; text-decoration: none; transition: var(--transition-fast); border-radius: var(--radius-sm); font-size: 0.875rem;" onmouseover="this.style.background='var(--primary-light)'" onmouseout="this.style.background='transparent'"><i class="fas fa-cog" style="width: 20px;"></i> Settings</a>
                        <?php else: ?>
                            <a href="../customer/profile.php" style="display: block; color: var(--text-primary); padding: 0.6rem 1rem; text-decoration: none; transition: var(--transition-fast); border-radius: var(--radius-sm); font-size: 0.875rem;" onmouseover="this.style.background='var(--primary-light)'" onmouseout="this.style.background='transparent'"><i class="fas fa-user" style="width: 20px;"></i> Profile</a>
                        <?php endif; ?>
                        <div style="height: 1px; background: var(--border-color); margin: 0.5rem 0;"></div>
                        <a href="../logout.php" style="display: block; color: var(--error); padding: 0.6rem 1rem; text-decoration: none; transition: var(--transition-fast); border-radius: var(--radius-sm); font-size: 0.875rem;" onmouseover="this.style.background='var(--error-bg)'" onmouseout="this.style.background='transparent'"><i class="fas fa-sign-out-alt" style="width: 20px;"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    <div class="content-area">
