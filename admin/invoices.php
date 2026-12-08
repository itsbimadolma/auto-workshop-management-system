<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

// Generate Invoice if coming from services
if (isset($_GET['create']) && is_numeric($_GET['create'])) {
    $service_id = $_GET['create'];
    
    // Check if invoice already exists
    $check_stmt = $conn->prepare("SELECT id FROM invoices WHERE service_id = ?");
    $check_stmt->execute([$service_id]);
    if ($check_stmt->fetch()) {
        $error = "Invoice already exists for this service.";
    } else {
        // Create initial invoice record
        $stmt = $conn->prepare("INSERT INTO invoices (service_id) VALUES (?)");
        $stmt->execute([$service_id]);
        $invoice_id = $conn->lastInsertId();
        header("Location: invoices.php?edit=" . $invoice_id);
        exit();
    }
}

// Handle Invoice Edit / Update
$edit_id = isset($_GET['edit']) ? $_GET['edit'] : null;
$invoice = null;

if ($edit_id) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $labor_charges = $_POST['labor_charges'] ?: 0;
        $parts_cost = $_POST['parts_cost'] ?: 0;
        $tax_percentage = $_POST['tax_percentage'] ?: 0; // Using percentage for simplicity in UI, storing raw value or computing total
        
        $subtotal = $labor_charges + $parts_cost;
        $tax = $subtotal * ($tax_percentage / 100);
        $total_amount = $subtotal + $tax;
        $payment_status = $_POST['payment_status'];

        $stmt = $conn->prepare("UPDATE invoices SET labor_charges=?, parts_cost=?, tax=?, total_amount=?, payment_status=? WHERE id=?");
        if ($stmt->execute([$labor_charges, $parts_cost, $tax, $total_amount, $payment_status, $edit_id])) {
            // Notify customer and admin about invoice update
            $info = $conn->prepare("
                SELECT c.user_id as customer_user_id, c.full_name as customer_name,
                       v.vehicle_name, v.registration_number
                FROM invoices i
                JOIN services s ON i.service_id = s.id
                JOIN vehicles v ON s.vehicle_id = v.id
                JOIN customers c ON v.customer_id = c.id
                WHERE i.id = ?
            ");
            $info->execute([$edit_id]);
            $inv_info = $info->fetch(PDO::FETCH_ASSOC);

            if ($inv_info) {
                $vehicle_label = $inv_info['vehicle_name'] . ' (' . $inv_info['registration_number'] . ')';
                $amount_str = 'Rs. ' . number_format($total_amount, 2);

                // Notify customer
                if ($inv_info['customer_user_id']) {
                    $status_icons = ['Unpaid' => '🧾', 'Partial' => '💳', 'Paid' => '✅'];
                    $icon = $status_icons[$payment_status] ?? '🧾';
                    $customer_msg = "{$icon} Your invoice for {$vehicle_label} has been updated. Amount: {$amount_str}. Status: {$payment_status}.";
                    $notif = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notif->execute([$inv_info['customer_user_id'], $customer_msg]);
                }

                // Notify admin
                $admin = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetch();
                if ($admin) {
                    $admin_msg = "💰 Invoice #{$edit_id} for {$inv_info['customer_name']} ({$vehicle_label}) updated. Total: {$amount_str}. Status: {$payment_status}.";
                    $notif = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notif->execute([$admin['id'], $admin_msg]);
                }
            }
            $success = "Invoice updated successfully.";
        }
    }

    $stmt = $conn->prepare("
        SELECT i.*, s.status as service_status, c.full_name as customer_name, v.registration_number
        FROM invoices i
        JOIN services s ON i.service_id = s.id
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON v.customer_id = c.id
        WHERE i.id = ?
    ");
    $stmt->execute([$edit_id]);
    $invoice = $stmt->fetch();
}

// Fetch all invoices
$invoices_stmt = $conn->query("
    SELECT i.*, c.full_name as customer_name, v.registration_number 
    FROM invoices i
    JOIN services s ON i.service_id = s.id
    JOIN vehicles v ON s.vehicle_id = v.id
    JOIN customers c ON v.customer_id = c.id
    ORDER BY i.created_at DESC
");
$invoices = $invoices_stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>Billing & Invoices</h2>
    <p>Manage payments and generate bills</p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($invoice): ?>
<div class="card mb-4" style="max-width: 600px;">
    <h3>Edit Invoice #<?php echo $invoice['id']; ?></h3>
    <p class="mb-3">Customer: <strong><?php echo htmlspecialchars($invoice['customer_name']); ?></strong> | Vehicle: <strong><?php echo htmlspecialchars($invoice['registration_number']); ?></strong></p>
    
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label" for="labor_charges">Labor Charges (Rs.)</label>
            <input type="number" step="0.01" id="labor_charges" name="labor_charges" class="form-control" value="<?php echo htmlspecialchars($invoice['labor_charges']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="parts_cost">Parts Cost (Rs.)</label>
            <input type="number" step="0.01" id="parts_cost" name="parts_cost" class="form-control" value="<?php echo htmlspecialchars($invoice['parts_cost']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="tax_percentage">Tax Percentage (%)</label>
            <?php 
                $subtotal = $invoice['labor_charges'] + $invoice['parts_cost'];
                $tax_percent = $subtotal > 0 ? ($invoice['tax'] / $subtotal) * 100 : 0;
            ?>
            <input type="number" step="0.01" id="tax_percentage" name="tax_percentage" class="form-control" value="<?php echo htmlspecialchars($tax_percent); ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="payment_status">Payment Status</label>
            <select id="payment_status" name="payment_status" class="form-control">
                <option value="Unpaid" <?php echo ($invoice['payment_status'] == 'Unpaid') ? 'selected' : ''; ?>>Unpaid</option>
                <option value="Partial" <?php echo ($invoice['payment_status'] == 'Partial') ? 'selected' : ''; ?>>Partial Payment</option>
                <option value="Paid" <?php echo ($invoice['payment_status'] == 'Paid') ? 'selected' : ''; ?>>Paid</option>
            </select>
        </div>
        
        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Update Invoice</button>
            <a href="invoices.php" class="btn" style="background: var(--light-gray); color: var(--dark-gray); margin-left: 0.5rem;">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Inv ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($invoices)): ?>
                    <?php foreach($invoices as $inv): ?>
                        <tr>
                            <td>#<?php echo $inv['id']; ?></td>
                            <td><?php echo htmlspecialchars($inv['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($inv['registration_number']); ?></td>
                            <td style="font-weight: 600;">Rs. <?php echo number_format($inv['total_amount'], 2); ?></td>
                            <td>
                                <?php
                                $badge_class = 'badge-pending';
                                if ($inv['payment_status'] === 'Paid') {
                                    $badge_class = 'badge-completed';
                                } elseif ($inv['payment_status'] === 'Partial') {
                                    $badge_class = 'badge-progress';
                                }
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($inv['payment_status']); ?></span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($inv['created_at'])); ?></td>
                            <td>
                                <a href="invoices.php?edit=<?php echo $inv['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fas fa-edit"></i></a>
                                <button class="btn btn-success" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick="window.print()"><i class="fas fa-print"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No invoices generated yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
