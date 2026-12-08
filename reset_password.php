<?php
require_once 'config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$success = '';
$valid_token = false;
$email = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$token]);
    if ($stmt->rowCount() > 0) {
        $valid_token = true;
        $email = $stmt->fetchColumn();
    } else {
        $error = "This password reset token is invalid or has expired.";
    }
} else {
    $error = "No reset token provided.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid_token) {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $conn->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hashed, $email]);

        // Delete all reset tokens for this email
        $conn->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

        $success = "Your password has been successfully reset. You can now login.";
        $valid_token = false; // Hide the form
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - AutoWorkshop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="auth-container">
    <div class="card auth-card">
        <div class="auth-header">
            <div class="auth-logo">Auto<span>Workshop</span></div>
            <h2>Set New Password</h2>
            <p>Create a secure new password for your account.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-times-circle"></i> <?php echo $error; ?>
            </div>
            <?php if (!$valid_token && !$success): ?>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="forgot_password.php" class="btn btn-primary">Request New Link</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <div style="text-align: center; margin-top: 1rem;">
                <a href="login.php" class="btn btn-primary" style="width: 100%;">Go to Login</a>
            </div>
        <?php endif; ?>

        <?php if ($valid_token): ?>
            <form action="" method="POST" data-validate>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fas fa-lock"></i> Update Password
                </button>
            </form>
        <?php endif; ?>
    </div>
    <script src="assets/js/app.js"></script>
</body>

</html>