<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';
requireCustomer();

$is_new = isset($_GET['new']); // came from registration
$error = '';
$success = '';

// Get customer profile
$stmt = $conn->prepare("SELECT id FROM customers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$customer = $stmt->fetch();
$customer_id = $customer ? $customer['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $customer_id) {
    $vehicle_name        = trim($_POST['vehicle_name']);
    $brand               = trim($_POST['brand']);
    $model               = trim($_POST['model']);
    $registration_number = trim($_POST['registration_number']);
    $engine_number       = trim($_POST['engine_number'] ?? '');
    $vehicle_type        = trim($_POST['vehicle_type'] ?? '');
    $fuel_type           = trim($_POST['fuel_type'] ?? '');
    $mileage             = trim($_POST['mileage'] ?? '');

    if (empty($vehicle_name) || empty($brand) || empty($model) || empty($registration_number)) {
        $error = "Vehicle Name, Brand, Model, and Registration Number are required.";
    } else {
        // Check if registration number is unique
        $check = $conn->prepare("SELECT id FROM vehicles WHERE registration_number = ?");
        $check->execute([$registration_number]);
        if ($check->fetch()) {
            $error = "A vehicle with that registration number already exists.";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO vehicles (customer_id, vehicle_name, brand, model, registration_number, engine_number, vehicle_type, fuel_type, mileage)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([$customer_id, $vehicle_name, $brand, $model, $registration_number, $engine_number, $vehicle_type, $fuel_type, $mileage])) {
                // Notify admin about the new vehicle
                $admin_stmt = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
                $admin = $admin_stmt->fetch();
                if ($admin) {
                    $notif = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notif->execute([$admin['id'], "🚗 New vehicle registered by {$_SESSION['full_name']}: {$vehicle_name} ({$registration_number}). Ready for service booking."]);
                }
                $success = "Vehicle added successfully!";
            } else {
                $error = "Failed to add vehicle. Please try again.";
            }
        }
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2><?php echo $is_new ? '🎉 Welcome! Add Your Vehicle' : 'Add a Vehicle'; ?></h2>
        <p><?php echo $is_new ? 'Your account is ready. Now add your vehicle so our team can serve you!' : 'Register a new vehicle to your account'; ?></p>
    </div>
    <a href="my_vehicles.php" class="btn" style="background: rgba(0,0,0,0.06); color: var(--text-primary);">
        <i class="fas fa-list"></i> My Vehicles
    </a>
</div>

<?php if ($is_new && !$success): ?>
<div class="alert alert-success" style="border-left: 4px solid var(--success); background: var(--success-bg);">
    <i class="fas fa-check-circle"></i>
    <strong>Account created!</strong> Please add your vehicle details below to get started.
</div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
        <a href="dashboard.php" class="btn btn-primary" style="margin-left: 1rem; padding: 0.3rem 0.8rem; font-size: 0.8rem;">Go to Dashboard</a>
        <a href="add_vehicle.php" class="btn" style="background: rgba(0,0,0,0.06); color: var(--text-primary); margin-left: 0.5rem; padding: 0.3rem 0.8rem; font-size: 0.8rem;">Add Another Vehicle</a>
    </div>
<?php endif; ?>

<div class="card" style="max-width: 800px;">
    <?php if (!$customer_id): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i> Your account profile is not set up yet. Please contact the workshop administrator.
        </div>
    <?php else: ?>
    <form method="POST" action="">
        <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="vehicle_name">Vehicle Name / Nickname *</label>
                <input type="text" id="vehicle_name" name="vehicle_name" class="form-control" placeholder="e.g. My Honda Shine" value="<?php echo htmlspecialchars($_POST['vehicle_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="brand">Brand / Make *</label>
                <input type="text" id="brand" name="brand" class="form-control" placeholder="e.g. Honda, Yamaha, Bajaj" value="<?php echo htmlspecialchars($_POST['brand'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="model">Model *</label>
                <input type="text" id="model" name="model" class="form-control" placeholder="e.g. Shine, FZ, Pulsar" value="<?php echo htmlspecialchars($_POST['model'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="registration_number">Registration Number *</label>
                <input type="text" id="registration_number" name="registration_number" class="form-control" placeholder="e.g. BA 1 KHA 1234" value="<?php echo htmlspecialchars($_POST['registration_number'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="engine_number">Engine Number</label>
                <input type="text" id="engine_number" name="engine_number" class="form-control" value="<?php echo htmlspecialchars($_POST['engine_number'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="vehicle_type">Vehicle Type</label>
                <select id="vehicle_type" name="vehicle_type" class="form-control">
                    <option value="">-- Select Type --</option>
                    <option value="Motorcycle" <?php echo ($_POST['vehicle_type'] ?? '') === 'Motorcycle' ? 'selected' : ''; ?>>Motorcycle / Bike</option>
                    <option value="Scooter" <?php echo ($_POST['vehicle_type'] ?? '') === 'Scooter' ? 'selected' : ''; ?>>Scooter</option>
                    <option value="Car" <?php echo ($_POST['vehicle_type'] ?? '') === 'Car' ? 'selected' : ''; ?>>Car</option>
                    <option value="Truck" <?php echo ($_POST['vehicle_type'] ?? '') === 'Truck' ? 'selected' : ''; ?>>Truck / Van</option>
                    <option value="Other" <?php echo ($_POST['vehicle_type'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="fuel_type">Fuel Type</label>
                <select id="fuel_type" name="fuel_type" class="form-control">
                    <option value="">-- Select Fuel --</option>
                    <option value="Petrol" <?php echo ($_POST['fuel_type'] ?? '') === 'Petrol' ? 'selected' : ''; ?>>Petrol</option>
                    <option value="Diesel" <?php echo ($_POST['fuel_type'] ?? '') === 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                    <option value="Electric" <?php echo ($_POST['fuel_type'] ?? '') === 'Electric' ? 'selected' : ''; ?>>Electric</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="mileage">Current Mileage (km)</label>
                <input type="text" id="mileage" name="mileage" class="form-control" placeholder="e.g. 15000" value="<?php echo htmlspecialchars($_POST['mileage'] ?? ''); ?>">
            </div>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> Register Vehicle
            </button>
            <?php if (!$is_new): ?>
            <a href="my_vehicles.php" class="btn" style="background: rgba(0,0,0,0.06); color: var(--text-primary); margin-left: 0.5rem;">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
