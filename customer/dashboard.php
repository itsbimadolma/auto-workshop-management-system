<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireCustomer();

$user_id = $_SESSION['user_id'];

// Get Customer ID associated with this user
$stmt = $conn->prepare("SELECT id FROM customers WHERE user_id = ?");
$stmt->execute([$user_id]);
$customer = $stmt->fetch();
$customer_id = $customer ? $customer['id'] : null;

// Fetch Dashboard Statistics for Customer
$stats = [
    'total_vehicles' => 0,
    'active_services' => 0,
    'completed_services' => 0,
    'unpaid_invoices' => 0
];

$recent_services = [];

if ($customer_id) {
    $stats['total_vehicles'] = $conn->query("SELECT COUNT(*) FROM vehicles WHERE customer_id = $customer_id")->fetchColumn();

    $stats['active_services'] = $conn->query("
        SELECT COUNT(*) FROM services s 
        JOIN vehicles v ON s.vehicle_id = v.id 
        WHERE v.customer_id = $customer_id AND s.status NOT IN ('Completed', 'Delivered')
    ")->fetchColumn();

    $stats['completed_services'] = $conn->query("
        SELECT COUNT(*) FROM services s 
        JOIN vehicles v ON s.vehicle_id = v.id 
        WHERE v.customer_id = $customer_id AND s.status IN ('Completed', 'Delivered')
    ")->fetchColumn();

    $stats['unpaid_invoices'] = $conn->query("
        SELECT COUNT(*) FROM invoices i
        JOIN services s ON i.service_id = s.id
        JOIN vehicles v ON s.vehicle_id = v.id
        WHERE v.customer_id = $customer_id AND i.payment_status != 'Paid'
    ")->fetchColumn();

    // Fetch Recent Activity (Recent Services)
    $stmt = $conn->prepare("
        SELECT s.id, v.registration_number, v.vehicle_name, s.status, s.created_at, s.expected_completion 
        FROM services s
        JOIN vehicles v ON s.vehicle_id = v.id
        WHERE v.customer_id = ?
        ORDER BY s.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$customer_id]);
    $recent_services = $stmt->fetchAll();

    // Fetch invoices for this customer
    $inv_stmt = $conn->prepare("
        SELECT i.id, i.labor_charges, i.parts_cost, i.tax, i.total_amount, i.payment_status, i.created_at,
               v.vehicle_name, v.registration_number
        FROM invoices i
        JOIN services s ON i.service_id = s.id
        JOIN vehicles v ON s.vehicle_id = v.id
        WHERE v.customer_id = ?
        ORDER BY i.created_at DESC
        LIMIT 5
    ");
    $inv_stmt->execute([$customer_id]);
    $customer_invoices = $inv_stmt->fetchAll();
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>Customer Dashboard</h2>
    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
</div>

<?php if (!$customer_id): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Your account is not yet linked to a customer profile. Please contact the
        workshop administrator.
    </div>
<?php else: ?>
    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3>My Vehicles</h3>
                <div class="value"><?php echo $stats['total_vehicles']; ?></div>
            </div>
            <div class="stat-icon info">
                <i class="fas fa-car"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Active Services</h3>
                <div class="value"><?php echo $stats['active_services']; ?></div>
            </div>
            <div class="stat-icon warning">
                <i class="fas fa-tools"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Completed Services</h3>
                <div class="value"><?php echo $stats['completed_services']; ?></div>
            </div>
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Unpaid Bills</h3>
                <div class="value"><?php echo $stats['unpaid_invoices']; ?></div>
            </div>
            <div class="stat-icon primary">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <h3 class="mb-3">Recent Service Activity</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Service ID</th>
                        <th>Vehicle</th>
                        <th>Status</th>
                        <th>Date Started</th>
                        <th>Expected Completion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_services)): ?>
                        <?php foreach ($recent_services as $service): ?>
                            <tr>
                                <td>#<?php echo $service['id']; ?></td>
                                <td><?php echo htmlspecialchars($service['vehicle_name'] . ' (' . $service['registration_number'] . ')'); ?>
                                </td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-pending';
                                    if ($service['status'] === 'Completed' || $service['status'] === 'Delivered') {
                                        $badge_class = 'badge-completed';
                                    } elseif ($service['status'] === 'In Progress') {
                                        $badge_class = 'badge-progress';
                                    } elseif ($service['status'] === 'Under Inspection') {
                                        $badge_class = 'badge-inspection';
                                    }
                                    ?>
                                    <span
                                        class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($service['status']); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($service['created_at'])); ?></td>
                                <td><?php echo $service['expected_completion'] ? date('M d, Y', strtotime($service['expected_completion'])) : 'Pending'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div style="text-align:center; padding: 2.5rem 0; color: var(--text-secondary);">
                                    <div style="width: 64px; height: 64px; background: rgba(37,99,235,0.05); border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 1.25rem;">
                                        <i class="fas fa-clipboard-list" style="font-size: 1.8rem; color: var(--primary); opacity: 0.8;"></i>
                                    </div>
                                    <h4 style="margin-bottom: 0.5rem; color: var(--text-primary);">No Service History</h4>
                                    <p style="font-size:0.9rem; margin: 0;">You haven't requested any services yet.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Billing & Invoices Summary -->
    <div class="card mb-4">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 style="margin: 0;">My Bills & Invoices</h3>
        </div>

        <?php if (!empty($customer_invoices)): ?>
            <?php
            $total_outstanding = array_sum(array_map(function ($i) {
                return $i['payment_status'] !== 'Paid' ? $i['total_amount'] : 0;
            }, $customer_invoices));
            ?>
            <?php if ($total_outstanding > 0): ?>
                <div
                    style="background: linear-gradient(135deg, rgba(244,63,94,0.08), rgba(79,70,229,0.08)); border: 1px solid rgba(244,63,94,0.15); border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="margin:0; font-size:0.85rem; color: var(--text-secondary);">Total Outstanding Balance</p>
                        <p style="margin:0; font-size:1.5rem; font-weight:800; color: var(--accent);">Rs.
                            <?php echo number_format($total_outstanding, 2); ?>
                        </p>
                    </div>
                    <i class="fas fa-file-invoice-dollar" style="font-size: 2rem; opacity: 0.2; color: var(--accent);"></i>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Vehicle</th>
                            <th>Labour</th>
                            <th>Parts</th>
                            <th>Tax</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customer_invoices as $inv): ?>
                            <tr>
                                <td style="font-weight:600;">#<?php echo $inv['id']; ?></td>
                                <td><?php echo htmlspecialchars($inv['vehicle_name'] . ' (' . $inv['registration_number'] . ')'); ?>
                                </td>
                                <td>Rs. <?php echo number_format($inv['labor_charges'], 2); ?></td>
                                <td>Rs. <?php echo number_format($inv['parts_cost'], 2); ?></td>
                                <td>Rs. <?php echo number_format($inv['tax'], 2); ?></td>
                                <td style="font-weight:700; color:var(--primary);">Rs.
                                    <?php echo number_format($inv['total_amount'], 2); ?>
                                </td>
                                <td>
                                    <?php
                                    $bc = 'badge-pending';
                                    if ($inv['payment_status'] === 'Paid')
                                        $bc = 'badge-completed';
                                    elseif ($inv['payment_status'] === 'Partial')
                                        $bc = 'badge-progress';
                                    ?>
                                    <span
                                        class="badge <?php echo $bc; ?>"><?php echo htmlspecialchars($inv['payment_status']); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($inv['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align:center; padding: 2rem 0; color: var(--text-secondary);">
                <i class="fas fa-receipt" style="font-size: 2rem; opacity: 0.3; margin-bottom: 0.5rem; display:block;"></i>
                <p style="font-size:0.9rem;">No invoices yet. Once your vehicle is serviced, your bills will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>