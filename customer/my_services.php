<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireCustomer();

$user_id = $_SESSION['user_id'];

// Get Customer ID
$stmt = $conn->prepare("SELECT id FROM customers WHERE user_id = ?");
$stmt->execute([$user_id]);
$customer = $stmt->fetch();
$customer_id = $customer ? $customer['id'] : null;

$services = [];
if ($customer_id) {
    $stmt = $conn->prepare("
        SELECT s.*, v.registration_number, v.vehicle_name, i.total_amount, i.payment_status, i.id as invoice_id
        FROM services s
        JOIN vehicles v ON s.vehicle_id = v.id
        LEFT JOIN invoices i ON s.id = i.service_id
        WHERE v.customer_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$customer_id]);
    $services = $stmt->fetchAll();
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4" style="background: linear-gradient(135deg, var(--navy), var(--primary)); border-radius: var(--radius-lg); padding: 2.5rem 2rem; color: #fff; box-shadow: var(--shadow-card); position: relative; overflow: hidden;">
    <div style="position: relative; z-index: 2;">
        <h2 style="color: #fff; font-size: 1.8rem; margin-bottom: 0.5rem; letter-spacing: -0.01em;">Service History & Bills</h2>
        <p style="color: rgba(255,255,255,0.85); font-size: 1rem; margin: 0; font-weight: 500;">Track your vehicle service records and download bills.</p>
    </div>
    <i class="fas fa-file-invoice" style="position: absolute; right: -10px; bottom: -30px; font-size: 12rem; opacity: 0.1; transform: rotate(10deg);"></i>
</div>

<?php if (!$customer_id): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Your account is not yet linked to a customer profile.
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Service ID</th>
                        <th>Vehicle</th>
                        <th>Status</th>
                        <th>Date Started</th>
                        <th>Bill Total</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($services)): ?>
                        <?php foreach($services as $service): ?>
                            <tr>
                                <td>#<?php echo $service['id']; ?></td>
                                <td><?php echo htmlspecialchars($service['vehicle_name'] . ' (' . $service['registration_number'] . ')'); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-pending';
                                    if ($service['status'] === 'Completed' || $service['status'] === 'Delivered') {
                                        $badge_class = 'badge-completed';
                                    } elseif ($service['status'] === 'In Progress') {
                                        $badge_class = 'badge-progress';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($service['status']); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($service['created_at'])); ?></td>
                                <td><?php echo $service['total_amount'] ? 'Rs. '.number_format($service['total_amount'], 2) : '-'; ?></td>
                                <td>
                                    <?php if ($service['payment_status']): ?>
                                        <?php
                                        $pay_badge = 'badge-pending';
                                        if ($service['payment_status'] === 'Paid') $pay_badge = 'badge-completed';
                                        elseif ($service['payment_status'] === 'Partial') $pay_badge = 'badge-progress';
                                        ?>
                                        <span class="badge <?php echo $pay_badge; ?>"><?php echo htmlspecialchars($service['payment_status']); ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($service['invoice_id']): ?>
                                        <button class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick="window.print()"><i class="fas fa-download"></i> Bill</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div style="text-align:center; padding: 3rem 0; color: var(--text-secondary);">
                                    <div style="width: 64px; height: 64px; background: rgba(37,99,235,0.05); border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 1.25rem;">
                                        <i class="fas fa-history" style="font-size: 1.8rem; color: var(--primary); opacity: 0.8;"></i>
                                    </div>
                                    <h4 style="margin-bottom: 0.5rem; color: var(--text-primary);">No Service History Found</h4>
                                    <p style="font-size:0.9rem; margin: 0;">Once you request a service, the details will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
