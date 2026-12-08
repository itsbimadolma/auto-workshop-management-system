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

$vehicles = [];
if ($customer_id) {
    $stmt = $conn->prepare("SELECT * FROM vehicles WHERE customer_id = ? ORDER BY created_at DESC");
    $stmt->execute([$customer_id]);
    $vehicles = $stmt->fetchAll();
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>My Vehicles</h2>
    <p>View your registered vehicles</p>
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
                        <th>Reg. Number</th>
                        <th>Vehicle Name</th>
                        <th>Brand/Model</th>
                        <th>Type</th>
                        <th>Fuel</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($vehicles)): ?>
                        <?php foreach($vehicles as $vehicle): ?>
                            <tr>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($vehicle['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['vehicle_type']); ?></td>
                                <td><?php echo htmlspecialchars($vehicle['fuel_type']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No vehicles found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
