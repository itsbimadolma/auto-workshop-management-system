<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

// Fetch Services with Vehicle and Customer Info
$stmt = $conn->query("
    SELECT s.*, v.registration_number, v.vehicle_name, c.full_name as customer_name 
    FROM services s 
    JOIN vehicles v ON s.vehicle_id = v.id 
    JOIN customers c ON v.customer_id = c.id 
    ORDER BY s.created_at DESC
");
$services = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2>Service Tracking</h2>
        <p>Manage and track vehicle service status</p>
    </div>
    <a href="service_actions.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Service</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Service ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Status</th>
                    <th>Start Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($services)): ?>
                    <?php foreach($services as $service): ?>
                        <tr>
                            <td>#<?php echo $service['id']; ?></td>
                            <td><?php echo htmlspecialchars($service['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($service['registration_number']); ?></td>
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
                            <td><?php echo $service['start_date'] ? date('M d, Y', strtotime($service['start_date'])) : 'N/A'; ?></td>
                            <td>
                                <a href="service_actions.php?edit=<?php echo $service['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fas fa-edit"></i> Edit</a>
                                <?php if ($service['status'] === 'Completed'): ?>
                                    <a href="invoices.php?create=<?php echo $service['id']; ?>" class="btn btn-success" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fas fa-file-invoice"></i> Bill</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No services found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
