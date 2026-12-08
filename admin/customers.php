<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

// Handle deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $conn->prepare("DELETE FROM customers WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: customers.php");
    exit();
}

// Fetch Customers with vehicle count and login status
$stmt = $conn->query("
    SELECT c.*, 
           u.email as login_email, u.created_at as registered_at,
           COUNT(v.id) as vehicle_count
    FROM customers c
    LEFT JOIN users u ON c.user_id = u.id
    LEFT JOIN vehicles v ON v.customer_id = c.id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$customers = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2>Manage Customers</h2>
        <p>View, add, edit or delete customer records</p>
    </div>
    <a href="customer_actions.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Customer</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Account</th>
                    <th>Vehicles</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($customers)): ?>
                    <?php foreach($customers as $c): ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:0.75rem;">
                                    <div style="width:36px; height:36px; border-radius:50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display:flex; align-items:center; justify-content:center; color:white; font-weight:700; font-size:0.85rem; flex-shrink:0;">
                                        <?php echo strtoupper(substr($c['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <p style="font-weight:600; margin:0; font-size:0.875rem;"><?php echo htmlspecialchars($c['full_name']); ?></p>
                                        <p style="font-size:0.75rem; color:var(--text-secondary); margin:0;"><?php echo htmlspecialchars($c['email'] ?: '—'); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td style="font-size:0.875rem;"><?php echo htmlspecialchars($c['phone'] ?: '—'); ?></td>
                            <td>
                                <?php if ($c['login_email']): ?>
                                    <span style="background:rgba(16,185,129,0.1); color:var(--success); font-size:0.75rem; font-weight:600; padding:0.2rem 0.5rem; border-radius:999px;">
                                        <i class="fas fa-check-circle"></i> Linked
                                    </span>
                                <?php else: ?>
                                    <span style="background:rgba(245,158,11,0.1); color:var(--warning); font-size:0.75rem; font-weight:600; padding:0.2rem 0.5rem; border-radius:999px;">
                                        <i class="fas fa-exclamation-circle"></i> No Account
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="vehicles.php?customer=<?php echo $c['id']; ?>" style="font-weight:700; color:var(--primary); text-decoration:none;">
                                    <i class="fas fa-car" style="font-size:0.8rem;"></i> <?php echo $c['vehicle_count']; ?> vehicle<?php echo $c['vehicle_count'] != 1 ? 's' : ''; ?>
                                </a>
                            </td>
                            <td style="font-size:0.8rem; color:var(--text-secondary);"><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
                            <td>
                                <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                    <a href="customer_actions.php?edit=<?php echo $c['id']; ?>" class="btn btn-primary" style="padding:0.25rem 0.5rem; font-size:0.75rem;" title="Edit"><i class="fas fa-edit"></i></a>
                                    <a href="vehicles.php?customer=<?php echo $c['id']; ?>" class="btn" style="padding:0.25rem 0.5rem; font-size:0.75rem; background:rgba(6,182,212,0.1); color:var(--secondary);" title="View Vehicles"><i class="fas fa-car"></i></a>
                                    <a href="service_actions.php" class="btn" style="padding:0.25rem 0.5rem; font-size:0.75rem; background:rgba(245,158,11,0.1); color:var(--warning);" title="Add Service"><i class="fas fa-tools"></i></a>
                                    <a href="customers.php?delete=<?php echo $c['id']; ?>" class="btn btn-danger" style="padding:0.25rem 0.5rem; font-size:0.75rem;" onclick="return confirm('Delete this customer and all their data?')"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center" style="padding:2rem;">
                            No customers yet. <a href="customer_actions.php">Add the first customer</a>.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
