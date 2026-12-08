<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

$customer_id = isset($_GET['edit']) ? $_GET['edit'] : null;
$customer = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'user_id' => ''
];
$error = '';

if ($customer_id) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$customer_id]);
    $existing = $stmt->fetch();
    if ($existing) {
        $customer = $existing;
    } else {
        header("Location: customers.php");
        exit();
    }
}

// Fetch users for linking (only customers)
$users_stmt = $conn->query("SELECT id, full_name, email FROM users WHERE role = 'customer'");
$users = $users_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $user_id = !empty($_POST['user_id']) ? $_POST['user_id'] : null;

    if (empty($full_name) || empty($phone)) {
        $error = "Name and Phone are required.";
    } else {
        if ($customer_id) {
            $stmt = $conn->prepare("UPDATE customers SET full_name = ?, email = ?, phone = ?, address = ?, user_id = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $phone, $address, $user_id, $customer_id])) {
                header("Location: customers.php");
                exit();
            } else {
                $error = "Failed to update customer.";
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO customers (full_name, email, phone, address, user_id) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $phone, $address, $user_id])) {
                header("Location: customers.php");
                exit();
            } else {
                $error = "Failed to add customer.";
            }
        }
    }
    
    // Repopulate form
    $customer = $_POST;
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2><?php echo $customer_id ? 'Edit' : 'Add'; ?> Customer</h2>
    <p>Fill in the details below</p>
</div>

<div class="card" style="max-width: 600px;">
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label" for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($customer['full_name']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($customer['email']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="phone">Phone Number *</label>
            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="address">Address</label>
            <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($customer['address']); ?></textarea>
        </div>
        <div class="form-group mb-4">
            <label class="form-label" for="user_id">Link to User Account (Optional)</label>
            <select id="user_id" name="user_id" class="form-control">
                <option value="">-- No linked account --</option>
                <?php foreach($users as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo ($customer['user_id'] == $u['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($u['full_name'] . ' (' . $u['email'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button type="submit" class="btn btn-primary"><?php echo $customer_id ? 'Update' : 'Save'; ?> Customer</button>
        <a href="customers.php" class="btn" style="background: var(--light-gray); color: var(--dark-gray); margin-left: 0.5rem;">Cancel</a>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
