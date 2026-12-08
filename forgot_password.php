<?php
require_once 'config/database.php';
session_start();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)")->execute([$email, $token, $expires]);

            $_SESSION['reset_token'] = $token;
            $message = "A password reset link has been generated for your account.";
        } else {
            // Generic message for security
            $message = "If that email exists in our system, a password reset link has been sent.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - AutoWorkshop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="auth-container">
    <div class="card auth-card">
        <div class="auth-header">
            <div class="auth-logo"><i class="fas fa-car-side" style="color:var(--secondary); margin-right:6px;"></i>Auto<span>Workshop</span></div>
            <h2>Reset Password</h2>
            <p>Enter your email to receive a reset link</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-success" style="flex-direction: column; align-items: flex-start; gap: 0.75rem; padding: 1.25rem;">
                <div style="font-weight: 700; font-size: 1rem;"><i class="fas fa-check-circle" style="margin-right: 6px; color: var(--success);"></i>Reset Link Generated!</div>
                <div style="font-size: 0.875rem; line-height: 1.6; color: var(--text-secondary);"><?php echo $message; ?></div>
                <?php if (isset($_SESSION['reset_token'])): ?>
                    <a href="reset_password.php?token=<?php echo $_SESSION['reset_token']; ?>" 
                       class="btn btn-primary" 
                       style="width: 100%; margin-top: 0.25rem; text-align: center; text-decoration: none;">
                        <i class="fas fa-lock"></i> Open Password Reset Form
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <form action="" method="POST" data-validate>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="admin@workshop.com" required autofocus>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem;">
            Remembered your password? <a href="login.php" style="font-weight: 600;">Back to login</a>
        </div>
    </div>
    <script src="assets/js/app.js"></script>
</body>

</html>