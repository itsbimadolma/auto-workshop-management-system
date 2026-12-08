<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

// Fetch Dashboard Statistics
$stats = ['total_customers' => 0, 'total_vehicles' => 0, 'pending_services' => 0, 'completed_services' => 0, 'unpaid_invoices' => 0];

try {
    $stats['total_customers'] = $conn->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $stats['total_vehicles'] = $conn->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
    $stats['pending_services'] = $conn->query("SELECT COUNT(*) FROM services WHERE status IN ('Pending','Under Inspection','In Progress','Waiting for Parts')")->fetchColumn();
    $stats['completed_services'] = $conn->query("SELECT COUNT(*) FROM services WHERE status IN ('Completed','Delivered')")->fetchColumn();
    $stats['unpaid_invoices'] = $conn->query("SELECT COUNT(*) FROM invoices WHERE payment_status != 'Paid'")->fetchColumn();
    $stats['total_revenue'] = $conn->query("SELECT SUM(total_amount) FROM invoices WHERE payment_status = 'Paid'")->fetchColumn() ?: 0;

    // Monthly revenue for Chart.js
    $monthly_rev_query = $conn->query("
        SELECT DATE_FORMAT(created_at, '%b %Y') as month, SUM(total_amount) as revenue 
        FROM invoices 
        WHERE payment_status = 'Paid' 
        GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b %Y')
        ORDER BY DATE_FORMAT(created_at, '%Y-%m') ASC 
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Service status for Chart.js
    $status_query = $conn->query("
        SELECT status, COUNT(*) as count 
        FROM services 
        GROUP BY status
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Recent services activity
    $recent_activities = $conn->query("
        SELECT s.id, s.status, s.created_at, s.start_date, s.expected_completion,
               v.registration_number, v.vehicle_name,
               c.full_name as customer_name, c.id as customer_id
        FROM services s
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON v.customer_id = c.id
        ORDER BY s.created_at DESC
        LIMIT 5
    ")->fetchAll();

    // Newly registered customers (with vehicles)
    $new_customers = $conn->query("
        SELECT c.id, c.full_name, c.email, c.phone, c.created_at,
               u.email as login_email,
               COUNT(v.id) as vehicle_count
        FROM customers c
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN vehicles v ON v.customer_id = c.id
        GROUP BY c.id
        ORDER BY c.created_at DESC
        LIMIT 6
    ")->fetchAll();

    // Pending invoices
    $pending_invoices = $conn->query("
        SELECT i.id, i.total_amount, i.payment_status, i.created_at,
               c.full_name as customer_name,
               v.vehicle_name, v.registration_number
        FROM invoices i
        JOIN services s ON i.service_id = s.id
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON v.customer_id = c.id
        WHERE i.payment_status != 'Paid'
        ORDER BY i.created_at DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    $error = "Failed to fetch dashboard data.";
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>Admin Dashboard</h2>
    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Here's an overview of your workshop.</p>
</div>

<!-- Stats Grid -->
<div class="dashboard-grid" style="grid-template-columns: repeat(5, 1fr);">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Customers</h3>
            <div class="value"><?php echo $stats['total_customers']; ?></div>
        </div>
        <div class="stat-icon primary"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Vehicles</h3>
            <div class="value"><?php echo $stats['total_vehicles']; ?></div>
        </div>
        <div class="stat-icon info"><i class="fas fa-car"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Active Services</h3>
            <div class="value"><?php echo $stats['pending_services']; ?></div>
        </div>
        <div class="stat-icon warning"><i class="fas fa-tools"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Completed</h3>
            <div class="value"><?php echo $stats['completed_services']; ?></div>
        </div>
        <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Unpaid Bills</h3>
            <div class="value"><?php echo $stats['unpaid_invoices']; ?></div>
        </div>
        <div class="stat-icon" style="background: rgba(244, 63, 94, 0.1); color: var(--accent);"><i
                class="fas fa-file-invoice-dollar"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Revenue</h3>
            <div class="value">Rs. <?php echo number_format($stats['total_revenue'], 2); ?></div>
        </div>
        <div class="stat-icon success" style="background: rgba(16,185,129,0.15); color: #10B981;">
            <i class="fas fa-hand-holding-usd"></i>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div
    style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Revenue Chart -->
    <div class="card">
        <h3 style="font-size: 1.1rem; margin-bottom: 1rem; color: var(--text-primary);">Revenue (Last 6 Months)</h3>
        <div style="position: relative; height: 250px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
    <!-- Service Status Chart -->
    <div class="card">
        <h3 style="font-size: 1.1rem; margin-bottom: 1rem; color: var(--text-primary);">Service Status Overview</h3>
        <div style="position: relative; height: 250px; display: flex; justify-content: center;">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">

    <!-- New Customers Panel -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 style="margin: 0; font-size: 1rem;">Recent Customers & Vehicles</h3>
            <a href="customers.php" class="btn btn-primary" style="padding: 0.3rem 0.75rem; font-size: 0.78rem;"><i
                    class="fas fa-users"></i> All Customers</a>
        </div>
        <?php if (!empty($new_customers)): ?>
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($new_customers as $nc): ?>
                    <div
                        style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem; background: rgba(79,70,229,0.04); border-radius: var(--radius-md); border: 1px solid rgba(79,70,229,0.08);">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div
                                style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 0.9rem;">
                                <?php echo strtoupper(substr($nc['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <p style="font-weight: 600; font-size: 0.875rem; margin: 0; color: var(--text-primary);">
                                    <?php echo htmlspecialchars($nc['full_name']); ?></p>
                                <p style="font-size: 0.75rem; color: var(--text-secondary); margin: 0;">
                                    <?php echo htmlspecialchars($nc['email'] ?: $nc['login_email']); ?> &bull;
                                    <?php echo $nc['vehicle_count']; ?> vehicle(s)</p>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.4rem;">
                            <a href="customer_actions.php?edit=<?php echo $nc['id']; ?>" class="btn"
                                style="padding: 0.25rem 0.5rem; font-size: 0.7rem; background: rgba(79,70,229,0.1); color: var(--primary);"
                                title="Edit Customer"><i class="fas fa-edit"></i></a>
                            <a href="vehicles.php?customer=<?php echo $nc['id']; ?>" class="btn"
                                style="padding: 0.25rem 0.5rem; font-size: 0.7rem; background: rgba(6,182,212,0.1); color: var(--secondary);"
                                title="View Vehicles"><i class="fas fa-car"></i></a>
                            <a href="service_actions.php" class="btn"
                                style="padding: 0.25rem 0.5rem; font-size: 0.7rem; background: rgba(245,158,11,0.1); color: var(--warning);"
                                title="Add Service"><i class="fas fa-tools"></i></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: var(--text-secondary); text-align: center; padding: 2rem 0; font-size: 0.875rem;"><i
                    class="fas fa-user-slash" style="opacity:0.4;"></i><br>No customers yet.</p>
        <?php endif; ?>
    </div>

    <!-- Pending Invoices Panel -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 style="margin: 0; font-size: 1rem;">Pending Bills</h3>
            <a href="invoices.php" class="btn btn-primary" style="padding: 0.3rem 0.75rem; font-size: 0.78rem;"><i
                    class="fas fa-file-invoice-dollar"></i> All Invoices</a>
        </div>
        <?php if (!empty($pending_invoices)): ?>
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($pending_invoices as $pi): ?>
                    <div
                        style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem; background: rgba(239,68,68,0.03); border-radius: var(--radius-md); border: 1px solid rgba(239,68,68,0.08);">
                        <div>
                            <p style="font-weight: 600; font-size: 0.875rem; margin: 0;">
                                <?php echo htmlspecialchars($pi['customer_name']); ?></p>
                            <p style="font-size: 0.75rem; color: var(--text-secondary); margin: 0;">
                                <?php echo htmlspecialchars($pi['vehicle_name']); ?>
                                (<?php echo htmlspecialchars($pi['registration_number']); ?>)</p>
                        </div>
                        <div style="text-align: right;">
                            <p style="font-weight: 700; color: var(--primary); font-size: 0.95rem; margin: 0;">
                                $<?php echo number_format($pi['total_amount'], 2); ?></p>
                            <div style="display: flex; gap: 0.4rem; justify-content: flex-end; margin-top: 0.25rem;">
                                <?php
                                $bc = $pi['payment_status'] === 'Partial' ? 'badge-progress' : 'badge-pending';
                                ?>
                                <span class="badge <?php echo $bc; ?>"
                                    style="font-size: 0.65rem;"><?php echo $pi['payment_status']; ?></span>
                                <a href="invoices.php?edit=<?php echo $pi['id']; ?>" class="btn"
                                    style="padding: 0.2rem 0.5rem; font-size: 0.7rem; background: rgba(79,70,229,0.1); color: var(--primary);"><i
                                        class="fas fa-edit"></i></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: var(--text-secondary); text-align: center; padding: 2rem 0; font-size: 0.875rem;"><i
                    class="fas fa-check-double" style="opacity:0.4;"></i><br>All invoices are paid!</p>
        <?php endif; ?>
    </div>

</div>

<!-- Recent Service Activity -->
<div class="card mb-4">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3 style="margin: 0;">Recent Service Activity</h3>
        <a href="services.php" class="btn btn-primary" style="padding: 0.3rem 0.75rem; font-size: 0.78rem;"><i
                class="fas fa-tools"></i> All Services</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recent_activities)): ?>
                    <?php foreach ($recent_activities as $a): ?>
                        <tr>
                            <td>#<?php echo $a['id']; ?></td>
                            <td>
                                <a href="customer_actions.php?edit=<?php echo $a['customer_id']; ?>"
                                    style="font-weight: 500; color: var(--primary);">
                                    <?php echo htmlspecialchars($a['customer_name']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($a['vehicle_name'] . ' (' . $a['registration_number'] . ')'); ?>
                            </td>
                            <td>
                                <?php
                                $bc = 'badge-pending';
                                if (in_array($a['status'], ['Completed', 'Delivered']))
                                    $bc = 'badge-completed';
                                elseif ($a['status'] === 'In Progress')
                                    $bc = 'badge-progress';
                                ?>
                                <span class="badge <?php echo $bc; ?>"><?php echo htmlspecialchars($a['status']); ?></span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($a['created_at'])); ?></td>
                            <td style="display: flex; gap: 0.4rem;">
                                <a href="service_actions.php?edit=<?php echo $a['id']; ?>" class="btn btn-primary"
                                    style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" title="Edit Service"><i
                                        class="fas fa-edit"></i> Edit</a>
                                <?php if (in_array($a['status'], ['Completed', 'Delivered'])): ?>
                                    <a href="invoices.php?create=<?php echo $a['id']; ?>" class="btn btn-success"
                                        style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" title="Bill Customer"><i
                                            class="fas fa-file-invoice"></i> Bill</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No recent service activity. <a href="service_actions.php">Add a
                                service</a>.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const revData = <?php echo json_encode($monthly_rev_query); ?>;
        const statData = <?php echo json_encode($status_query); ?>;

        // Revenue Chart
        if (document.getElementById('revenueChart')) {
            new Chart(document.getElementById('revenueChart'), {
                type: 'line',
                data: {
                    labels: revData.map(d => d.month),
                    datasets: [{
                        label: 'Revenue ($)',
                        data: revData.map(d => parseFloat(d.revenue)),
                        borderColor: '#2563EB',
                        backgroundColor: 'rgba(37,99,235,0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        // Status Chart
        if (document.getElementById('statusChart')) {
            const bgColors = {
                'Pending': '#F59E0B',
                'Under Inspection': '#8B5CF6',
                'In Progress': '#3B82F6',
                'Waiting for Parts': '#EF4444',
                'Completed': '#10B981',
                'Delivered': '#059669'
            };
            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: statData.map(d => d.status),
                    datasets: [{
                        data: statData.map(d => parseInt(d.count)),
                        backgroundColor: statData.map(d => bgColors[d.status] || '#94A3B8'),
                        borderWidth: 0
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, cutout: '70%' }
            });
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>