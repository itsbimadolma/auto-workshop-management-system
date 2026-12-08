<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

$vehicle_id = isset($_GET['edit']) ? $_GET['edit'] : null;
$vehicle = [
    'customer_id' => '',
    'vehicle_name' => '',
    'brand' => '',
    'model' => '',
    'registration_number' => '',
    'engine_number' => '',
    'vehicle_type' => '',
    'fuel_type' => '',
    'mileage' => ''
];
$error = '';

if ($vehicle_id) {
    $stmt = $conn->prepare("SELECT * FROM vehicles WHERE id = ?");
    $stmt->execute([$vehicle_id]);
    $existing = $stmt->fetch();
    if ($existing) {
        $vehicle = $existing;
    } else {
        header("Location: vehicles.php");
        exit();
    }
}

// Fetch Customers for assignment
$customers_stmt = $conn->query("SELECT id, full_name, phone FROM customers ORDER BY full_name ASC");
$customers = $customers_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'];
    $vehicle_name = trim($_POST['vehicle_name']);
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $registration_number = trim($_POST['registration_number']);
    $engine_number = trim($_POST['engine_number']);
    $vehicle_type = trim($_POST['vehicle_type']);
    $fuel_type = trim($_POST['fuel_type']);
    $mileage = trim($_POST['mileage']);

    if (empty($customer_id) || empty($vehicle_name) || empty($registration_number)) {
        $error = "Customer, Vehicle Name, and Registration Number are required.";
    } else {
        if ($vehicle_id) {
            $stmt = $conn->prepare("UPDATE vehicles SET customer_id=?, vehicle_name=?, brand=?, model=?, registration_number=?, engine_number=?, vehicle_type=?, fuel_type=?, mileage=? WHERE id=?");
            if ($stmt->execute([$customer_id, $vehicle_name, $brand, $model, $registration_number, $engine_number, $vehicle_type, $fuel_type, $mileage, $vehicle_id])) {
                header("Location: vehicles.php");
                exit();
            } else {
                $error = "Failed to update vehicle.";
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO vehicles (customer_id, vehicle_name, brand, model, registration_number, engine_number, vehicle_type, fuel_type, mileage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$customer_id, $vehicle_name, $brand, $model, $registration_number, $engine_number, $vehicle_type, $fuel_type, $mileage])) {
                header("Location: vehicles.php");
                exit();
            } else {
                $error = "Failed to add vehicle.";
            }
        }
    }
    
    // Repopulate form
    $vehicle = $_POST;
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2><?php echo $vehicle_id ? 'Edit' : 'Add'; ?> Vehicle</h2>
    <p>Fill in the vehicle details</p>
</div>

<div class="card" style="max-width: 800px;">
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="customer_id">Select Customer *</label>
                <select id="customer_id" name="customer_id" class="form-control" required>
                    <option value="">-- Choose Customer --</option>
                    <?php foreach($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($vehicle['customer_id'] == $c['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['full_name'] . ' (' . $c['phone'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="vehicle_name">Vehicle Name *</label>
                <input type="text" id="vehicle_name" name="vehicle_name" class="form-control" value="<?php echo htmlspecialchars($vehicle['vehicle_name']); ?>" required placeholder="e.g., John's Honda">
            </div>
            <div class="form-group">
                <label class="form-label" for="registration_number">Registration Number *</label>
                <input type="text" id="registration_number" name="registration_number" class="form-control" value="<?php echo htmlspecialchars($vehicle['registration_number']); ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="brand">Brand</label>
                <input type="text" id="brand" name="brand" class="form-control" value="<?php echo htmlspecialchars($vehicle['brand']); ?>" placeholder="e.g., Toyota">
            </div>
            <div class="form-group">
                <label class="form-label" for="model">Model</label>
                <input type="text" id="model" name="model" class="form-control" value="<?php echo htmlspecialchars($vehicle['model']); ?>" placeholder="e.g., Camry">
            </div>

            <div class="form-group">
                <label class="form-label" for="vehicle_type">Vehicle Type</label>
                <select id="vehicle_type" name="vehicle_type" class="form-control">
                    <option value="">-- Select --</option>
                    <option value="Car" <?php echo ($vehicle['vehicle_type'] == 'Car') ? 'selected' : ''; ?>>Car</option>
                    <option value="Bike" <?php echo ($vehicle['vehicle_type'] == 'Bike') ? 'selected' : ''; ?>>Bike</option>
                    <option value="Truck" <?php echo ($vehicle['vehicle_type'] == 'Truck') ? 'selected' : ''; ?>>Truck</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="fuel_type">Fuel Type</label>
                <select id="fuel_type" name="fuel_type" class="form-control">
                    <option value="">-- Select --</option>
                    <option value="Petrol" <?php echo ($vehicle['fuel_type'] == 'Petrol') ? 'selected' : ''; ?>>Petrol</option>
                    <option value="Diesel" <?php echo ($vehicle['fuel_type'] == 'Diesel') ? 'selected' : ''; ?>>Diesel</option>
                    <option value="Electric" <?php echo ($vehicle['fuel_type'] == 'Electric') ? 'selected' : ''; ?>>Electric</option>
                    <option value="Hybrid" <?php echo ($vehicle['fuel_type'] == 'Hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="engine_number">Engine Number</label>
                <input type="text" id="engine_number" name="engine_number" class="form-control" value="<?php echo htmlspecialchars($vehicle['engine_number']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="mileage">Current Mileage</label>
                <input type="text" id="mileage" name="mileage" class="form-control" value="<?php echo htmlspecialchars($vehicle['mileage']); ?>" placeholder="e.g., 45000 km">
            </div>
        </div>
        
        <div class="mt-3">
            <button type="submit" class="btn btn-primary"><?php echo $vehicle_id ? 'Update' : 'Save'; ?> Vehicle</button>
            <a href="vehicles.php" class="btn" style="background: var(--light-gray); color: var(--dark-gray); margin-left: 0.5rem;">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
