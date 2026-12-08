<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

$error = '';
$success = '';

// Fetch current admin details
$stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($full_name) || empty($email)) {
        $error = "Full Name and Email are required.";
    } else {
        try {
            if (!empty($password)) {
                // Update with new password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?");
                $update_stmt->execute([$full_name, $email, $hashed_password, $_SESSION['user_id']]);
            } else {
                // Update without password
                $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                $update_stmt->execute([$full_name, $email, $_SESSION['user_id']]);
            }
            
            // Update session variables
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully.";
            
            // Refresh admin details
            $admin['full_name'] = $full_name;
            $admin['email'] = $email;

        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = "Email address is already in use.";
            } else {
                $error = "An error occurred while updating the profile.";
            }
        }
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>Update Profile</h2>
    <p>Manage your administrator account settings</p>
</div>

<div class="card" style="max-width: 600px;">
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="update_admin.php">
        <div class="form-group">
            <label class="form-label" for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
        </div>
        
        <div class="form-group mb-4">
            <label class="form-label" for="password">New Password (leave blank to keep current)</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="••••••••">
        </div>
        
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
