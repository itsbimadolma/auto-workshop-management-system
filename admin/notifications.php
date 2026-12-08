<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

$user_id = $_SESSION['user_id'];

// Handle mark read action
if (isset($_GET['mark_read'])) {
    if ($_GET['mark_read'] === '1' || $_GET['mark_read'] === 'all') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
    } else {
        $notif_id = (int)$_GET['mark_read'];
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id = ?");
        $stmt->execute([$user_id, $notif_id]);
    }
    header("Location: notifications.php");
    exit();
}

// Fetch all notifications for the admin
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>System Notifications</h2>
    <p>View all recent alerts and administrative updates</p>
</div>

<div class="card mb-4">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <h3 style="margin: 0;">Notification History</h3>
        <?php
        $unread_exists = false;
        foreach($notifications as $n) {
            if($n['is_read'] == 0) { $unread_exists = true; break; }
        }
        ?>
        <?php if ($unread_exists): ?>
            <a href="notifications.php?mark_read=1" class="btn btn-primary" style="font-size: 0.85rem;"><i class="fas fa-check-double"></i> Mark All as Read</a>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 15%;">Date & Time</th>
                    <th>Message</th>
                    <th style="width: 15%; text-align: right;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($notifications)): ?>
                    <?php foreach($notifications as $notif): ?>
                        <tr style="<?php echo $notif['is_read'] == 0 ? 'background-color: var(--primary-light); font-weight: 500;' : ''; ?>">
                            <td style="color: var(--text-secondary); font-size: 0.9rem;">
                                <?php echo date('M d, Y', strtotime($notif['created_at'])); ?><br>
                                <small><?php echo date('g:i A', strtotime($notif['created_at'])); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($notif['message']); ?></td>
                            <td style="text-align: right;">
                                <?php if($notif['is_read'] == 0): ?>
                                    <a href="notifications.php?mark_read=<?php echo $notif['id']; ?>" class="badge badge-pending" style="text-decoration: none; cursor: pointer;" title="Click to mark as read">Unread</a>
                                <?php else: ?>
                                    <span class="badge" style="background: transparent; color: var(--text-muted); border: 1px solid var(--border-color);">Read</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center" style="padding: 2rem;">
                            <i class="fas fa-bell-slash" style="font-size: 2rem; color: var(--text-muted); margin-bottom: 1rem;"></i>
                            <p style="color: var(--text-secondary);">You have no notifications yet.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
