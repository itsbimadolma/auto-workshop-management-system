<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

$service_id = isset($_GET['edit']) ? $_GET['edit'] : null;
$service = [
    'vehicle_id' => isset($_GET['vehicle']) ? (int)$_GET['vehicle'] : '',
    'status' => 'Pending',
    'start_date' => date('Y-m-d'),
    'expected_completion' => '',
    'service_notes' => '',
    'mechanic_remarks' => '',
    'next_service_date' => ''
];
$error = '';

if ($service_id) {
    $stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $existing = $stmt->fetch();
    if ($existing) {
        $service = $existing;
    } else {
        header("Location: services.php");
        exit();
    }
}

// Fetch Vehicles for assignment
$vehicles_stmt = $conn->query("
    SELECT v.id, v.registration_number, c.full_name 
    FROM vehicles v 
    JOIN customers c ON v.customer_id = c.id 
    ORDER BY v.registration_number ASC
");
$vehicles = $vehicles_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id = $_POST['vehicle_id'];
    $status = $_POST['status'];
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $expected_completion = !empty($_POST['expected_completion']) ? $_POST['expected_completion'] : null;
    $service_notes = trim($_POST['service_notes']);
    $mechanic_remarks = trim($_POST['mechanic_remarks']);
    $next_service_date = !empty($_POST['next_service_date']) ? $_POST['next_service_date'] : null;

    if (empty($vehicle_id) || empty($status)) {
        $error = "Vehicle and Status are required.";
    } else {
        if ($service_id) {
            // Detect if status changed
            $old_status = $service['status'];

            $stmt = $conn->prepare("UPDATE services SET vehicle_id=?, status=?, start_date=?, expected_completion=?, service_notes=?, mechanic_remarks=?, next_service_date=? WHERE id=?");
            if ($stmt->execute([$vehicle_id, $status, $start_date, $expected_completion, $service_notes, $mechanic_remarks, $next_service_date, $service_id])) {
                // Log history
                $log_stmt = $conn->prepare("INSERT INTO service_history (service_id, status, log_message) VALUES (?, ?, ?)");
                $log_stmt->execute([$service_id, $status, "Service updated. Admin modified service details."]);

                // Notify customer if status has changed
                if ($old_status !== $status) {
                    $vehicle_stmt = $conn->prepare("
                        SELECT v.vehicle_name, v.registration_number, c.user_id 
                        FROM vehicles v
                        JOIN customers c ON v.customer_id = c.id
                        WHERE v.id = ?
                    ");
                    $vehicle_stmt->execute([$vehicle_id]);
                    $vehicle_info = $vehicle_stmt->fetch(PDO::FETCH_ASSOC);

                    if ($vehicle_info && $vehicle_info['user_id']) {
                        $status_icons = [
                            'Pending'           => '⏳',
                            'Under Inspection'  => '🔍',
                            'In Progress'       => '🔧',
                            'Waiting for Parts' => '📦',
                            'Completed'         => '✅',
                            'Delivered'         => '🚗',
                        ];
                        $icon = $status_icons[$status] ?? '🔔';
                        $vehicle_label = $vehicle_info['vehicle_name'] . ' (' . $vehicle_info['registration_number'] . ')';
                        $notif_msg = "{$icon} Your vehicle {$vehicle_label} status has been updated to: {$status}.";

                        $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                        $notif_stmt->execute([$vehicle_info['user_id'], $notif_msg]);
                    }
                }

                header("Location: services.php");
                exit();
            } else {
                $error = "Failed to update service.";
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO services (vehicle_id, status, start_date, expected_completion, service_notes, mechanic_remarks, next_service_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$vehicle_id, $status, $start_date, $expected_completion, $service_notes, $mechanic_remarks, $next_service_date])) {
                $new_service_id = $conn->lastInsertId();
                // Log history
                $log_stmt = $conn->prepare("INSERT INTO service_history (service_id, status, log_message) VALUES (?, ?, ?)");
                $log_stmt->execute([$new_service_id, $status, "Service created."]);

                // Notify customer of new service booking
                $vehicle_stmt = $conn->prepare("
                    SELECT v.vehicle_name, v.registration_number, c.user_id 
                    FROM vehicles v
                    JOIN customers c ON v.customer_id = c.id
                    WHERE v.id = ?
                ");
                $vehicle_stmt->execute([$vehicle_id]);
                $vehicle_info = $vehicle_stmt->fetch(PDO::FETCH_ASSOC);

                if ($vehicle_info && $vehicle_info['user_id']) {
                    $vehicle_label = $vehicle_info['vehicle_name'] . ' (' . $vehicle_info['registration_number'] . ')';
                    $notif_msg = "📋 A new service has been booked for your vehicle {$vehicle_label}. Current status: {$status}.";
                    $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notif_stmt->execute([$vehicle_info['user_id'], $notif_msg]);
                }

                header("Location: services.php");
                exit();
            } else {
                $error = "Failed to add service.";
            }
        }
    }
    
    $service = $_POST;
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2><?php echo $service_id ? 'Edit' : 'Add'; ?> Service Record</h2>
    <p>Track vehicle repair and service status</p>
</div>

<div class="card" style="max-width: 800px;">
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="vehicle_id">Select Vehicle *</label>
                <select id="vehicle_id" name="vehicle_id" class="form-control" required>
                    <option value="">-- Choose Vehicle --</option>
                    <?php foreach($vehicles as $v): ?>
                        <option value="<?php echo $v['id']; ?>" <?php echo ($service['vehicle_id'] == $v['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($v['registration_number'] . ' - ' . $v['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="status">Service Status *</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="Pending" <?php echo ($service['status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="Under Inspection" <?php echo ($service['status'] == 'Under Inspection') ? 'selected' : ''; ?>>Under Inspection</option>
                    <option value="In Progress" <?php echo ($service['status'] == 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                    <option value="Waiting for Parts" <?php echo ($service['status'] == 'Waiting for Parts') ? 'selected' : ''; ?>>Waiting for Parts</option>
                    <option value="Completed" <?php echo ($service['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                    <option value="Delivered" <?php echo ($service['status'] == 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
                </select>
            </div>
            <div class="form-group"></div> <!-- Empty spacer -->

            <div class="form-group">
                <label class="form-label" for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($service['start_date']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="expected_completion">Expected Completion</label>
                <input type="date" id="expected_completion" name="expected_completion" class="form-control" value="<?php echo htmlspecialchars($service['expected_completion']); ?>">
            </div>
            
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="service_notes">Service Notes / Issues Reported</label>
                <textarea id="service_notes" name="service_notes" class="form-control" rows="3"><?php echo htmlspecialchars($service['service_notes']); ?></textarea>
            </div>
            
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="mechanic_remarks">Mechanic Remarks</label>
                <textarea id="mechanic_remarks" name="mechanic_remarks" class="form-control" rows="3"><?php echo htmlspecialchars($service['mechanic_remarks']); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="next_service_date">Next Suggested Service Date</label>
                <input type="date" id="next_service_date" name="next_service_date" class="form-control" value="<?php echo htmlspecialchars($service['next_service_date']); ?>">
            </div>
        </div>
        
        <div class="mt-3">
            <button type="submit" class="btn btn-primary"><?php echo $service_id ? 'Update' : 'Save'; ?> Service</button>
            <a href="services.php" class="btn" style="background: var(--light-gray); color: var(--dark-gray); margin-left: 0.5rem;">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
