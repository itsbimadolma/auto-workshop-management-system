<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } else {
        header("Location: customer/dashboard.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Workshop Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <!-- Navbar -->
    <nav class="landing-nav">
        <div class="landing-brand">
            Auto<span>Workshop</span>
        </div>
        <div class="nav-links">
            <a href="login.php" class="btn btn-hero-secondary"
                style="padding: 0.5rem 1.25rem; margin-right: 0.5rem;">Sign In</a>
            <a href="register.php" class="btn btn-hero-primary" style="padding: 0.5rem 1.25rem;">Create Account</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="landing-hero">
        <div style="max-width: 900px; z-index: 10;">
            <div class="hero-badge">
                <i class="fas fa-star"></i>
                Premium Auto Service Experience
            </div>
            <h1 class="hero-title">
                Smarter Management for your <span>Vehicle Services</span>
            </h1>
            <p class="hero-subtitle">
                A modern, seamless platform to track repairs, manage billing, and stay updated with your vehicle's
                health. Sign up today and experience auto service like never before.
            </p>
            <div class="hero-actions">
                <a href="register.php" class="btn btn-hero-primary">
                    Get Started Now
                </a>
                <a href="#features" class="btn btn-hero-secondary">
                    Learn More
                </a>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="features-section" id="features">
        <div style="text-align:center; margin-bottom: 4rem;">
            <h2 style="font-size: 2.25rem; margin-bottom: 1rem;">Everything You Need</h2>
            <p style="color: var(--text-muted); max-width: 600px; margin: 0 auto;">A complete suite of tools to make
                managing your workshop and vehicle servicing as smooth as possible.</p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-car"></i></div>
                <h3>Vehicle Management</h3>
                <p>Register all your vehicles in one place. Keep track of models, engine numbers, and basic details
                    easily.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-wrench"></i></div>
                <h3>Service Tracking</h3>
                <p>Get real-time updates on your repair status. Know exactly when your vehicle is under inspection or
                    completed.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                <h3>Digital Billing</h3>
                <p>Transparent and itemized billing. View parts and labor charges, and download your invoices instantly
                    as PDFs.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-bell"></i></div>
                <h3>Smart Notifications</h3>
                <p>Never miss an update. Receive automated alerts for service completions, new invoices, and upcoming
                    service dates.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-chart-pie"></i></div>
                <h3>Admin Analytics</h3>
                <p>Comprehensive dashboard for workshop owners to track total revenue, active services, and customer
                    growth.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                <h3>Secure Platform</h3>
                <p>Built with enterprise-grade security practices, ensuring your data, history, and billing records are
                    safe.</p>
            </div>
        </div>
    </div>

    <footer
        style="background: var(--navy); border-top: 1px solid rgba(255,255,255,0.05); padding: 2rem; text-align: center; color: var(--text-muted);">
        <p>&copy; <?php echo date('Y'); ?> AutoWorkshop Management System. All rights reserved.</p>
    </footer>

    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>

</html>