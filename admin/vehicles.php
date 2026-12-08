<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

// Handle deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $conn->prepare("DELETE FROM vehicles WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: vehicles.php" . (isset($_GET['customer']) ? "?customer=" . (int)$_GET['customer'] : ""));
    exit();
}

// Optional filter by customer
$customer_filter = isset($_GET['customer']) && is_numeric($_GET['customer']) ? (int)$_GET['customer'] : null;
$filter_name = '';

if ($customer_filter) {
    $cf = $conn->prepare("SELECT full_name FROM customers WHERE id = ?");
    $cf->execute([$customer_filter]);
    $cf_row = $cf->fetch();
    $filter_name = $cf_row ? $cf_row['full_name'] : '';
    $stmt = $conn->prepare("
        SELECT v.*, c.full_name as customer_name, c.id as customer_id
        FROM vehicles v
        JOIN customers c ON v.customer_id = c.id
        WHERE v.customer_id = ?
        ORDER BY v.created_at DESC
    ");
    $stmt->execute([$customer_filter]);
} else {
    $stmt = $conn->query("
        SELECT v.*, c.full_name as customer_name, c.id as customer_id
        FROM vehicles v
        JOIN customers c ON v.customer_id = c.id
        ORDER BY v.created_at DESC
    ");
}
$vehicles = $stmt->fetchAll();

// All customers for filter dropdown
$all_customers = $conn->query("SELECT id, full_name FROM customers ORDER BY full_name ASC")->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2>Manage Vehicles <?php echo $filter_name ? "— <span style='color:var(--primary)'>".htmlspecialchars($filter_name)."</span>" : ""; ?></h2>
        <p>View, add, edit or delete vehicle records</p>
    </div>
    <div style="display:flex; gap:0.5rem; align-items: center;">
        <a href="vehicle_actions.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Vehicle</a>
        <?php if ($customer_filter): ?>
        <a href="vehicles.php" class="btn" style="background: rgba(0,0,0,0.06); color:var(--text-primary);">
            <i class="fas fa-times"></i> Clear Filter
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Customer Filter -->
<div class="card mb-3" style="padding: 1rem 1.5rem;">
    <form method="GET" action="" style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
        <label style="font-weight:600; font-size:0.875rem; color:var(--text-secondary);">Filter by Customer:</label>
        <select name="customer" class="form-control" style="max-width:280px;" onchange="this.form.submit()">
            <option value="">-- All Customers --</option>
            <?php foreach($all_customers as $ac): ?>
                <option value="<?php echo $ac['id']; ?>" <?php echo $customer_filter == $ac['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($ac['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!$customer_filter): ?><button type="submit" class="btn btn-primary" style="padding:0.4rem 1rem;">Filter</button><?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Reg. Number</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Brand / Model</th>
                    <th>Type</th>
                    <th>Fuel</th>
                    <th>Mileage</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($vehicles)): ?>
                    <?php foreach($vehicles as $v): ?>
                        <tr>
                            <td style="font-weight:700; color:var(--primary);"><?php echo htmlspecialchars($v['registration_number']); ?></td>
                            <td>
                                <a href="customer_actions.php?edit=<?php echo $v['customer_id']; ?>" style="color:var(--primary); font-weight:500;">
                                    <?php echo htmlspecialchars($v['customer_name']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($v['vehicle_name']); ?></td>
                            <td><?php echo htmlspecialchars($v['brand'] . ' ' . $v['model']); ?></td>
                            <td><?php echo htmlspecialchars($v['vehicle_type'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($v['fuel_type'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($v['mileage'] ? $v['mileage'] . ' km' : '—'); ?></td>
                            <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                <a href="vehicle_actions.php?edit=<?php echo $v['id']; ?>" class="btn btn-primary" style="padding:0.25rem 0.5rem; font-size:0.75rem;" title="Edit Vehicle"><i class="fas fa-edit"></i></a>
                                <a href="service_actions.php?vehicle=<?php echo $v['id']; ?>" class="btn" style="padding:0.25rem 0.5rem; font-size:0.75rem; background:rgba(245,158,11,0.12); color:var(--warning);" title="Add Service"><i class="fas fa-tools"></i></a>
                                <a href="vehicles.php?delete=<?php echo $v['id']; ?><?php echo $customer_filter ? '&customer='.$customer_filter : ''; ?>" class="btn btn-danger" style="padding:0.25rem 0.5rem; font-size:0.75rem;" onclick="return confirm('Delete this vehicle?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center" style="padding:2rem;">
                            <?php echo $filter_name ? "No vehicles for <strong>".htmlspecialchars($filter_name)."</strong> yet." : "No vehicles found."; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
