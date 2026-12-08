<?php
require_once 'config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php'));
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];

    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_pass)) {
        $error = "Full name, email and password are required.";
    } elseif ($password !== $confirm_pass) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email is already registered.";
        } else {
            $conn->beginTransaction();
            try {
                // 1. Create user account
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'customer')");
                $stmt->execute([$full_name, $email, $hashed]);
                $user_id = $conn->lastInsertId();

                // 2. Auto-create linked customer profile
                $stmt = $conn->prepare("INSERT INTO customers (user_id, full_name, email, phone, address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $full_name, $email, $phone, $address]);

                $conn->commit();

                // 3. Notify admin of new registration
                $admin_stmt = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
                $admin = $admin_stmt->fetch();
                if ($admin) {
                    $notif = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notif->execute([$admin['id'], "👤 New customer registered: {$full_name} ({$email}). Please review and link their vehicle."]);
                }

                // 4. Auto-login and redirect to vehicle setup
                $_SESSION['user_id'] = $user_id;
                $_SESSION['role'] = 'customer';
                $_SESSION['full_name'] = $full_name;
                header("Location: customer/add_vehicle.php?new=1");
                exit();

            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Auto Workshop Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="auth-container">
        <div class="card auth-card" style="max-width: 480px;">
            <div class="auth-header">
                <h2>Create Account</h2>
                <p>Register as a new customer</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="+977-XXXXXXXXXX">
                </div>
                <div class="form-group">
                    <label class="form-label" for="address">Address</label>
                    <input type="text" id="address" name="address" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <div class="form-group mb-4">
                    <label class="form-label" for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Create Account & Add My Vehicle
                </button>
            </form>

            <div class="text-center mt-3" style="font-size: 0.875rem;">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>

</html>