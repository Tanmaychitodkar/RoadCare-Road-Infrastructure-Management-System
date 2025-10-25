<?php
$pageTitle = "Home";
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero-section">
    <div class="container">
        <h1 class="display-4 mb-4">
            <i class="fas fa-road"></i> Welcome to RoadCare
        </h1>
        <p class="lead mb-4">
            Your Voice Matters! Report road issues and help us maintain safer, better roads for everyone.
        </p>
        <?php if (!isLoggedIn()): ?>
            <div>
                <a href="auth/register.php" class="btn btn-primary-custom btn-lg me-2">
                    <i class="fas fa-user-plus"></i> Get Started
                </a>
                <a href="auth/login.php" class="btn btn-secondary-custom btn-lg">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        <?php else: ?>
            <a href="dashboard.php" class="btn btn-light btn-lg">
                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="container my-5">
    <h2 class="text-center mb-5">How It Works</h2>
    <div class="row">
        <div class="col-md-4 text-center mb-4">
            <div class="feature-icon">
                <i class="fas fa-camera"></i>
            </div>
            <h4>1. Report Issues</h4>
            <p>Take a photo of the road problem and submit a report with location details.</p>
        </div>
        <div class="col-md-4 text-center mb-4">
            <div class="feature-icon">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <h4>2. Track Progress</h4>
            <p>Monitor the status of your report as it goes through review and repair.</p>
        </div>
        <div class="col-md-4 text-center mb-4">
            <div class="feature-icon">
                <i class="fas fa-tools"></i>
            </div>
            <h4>3. Get Fixed</h4>
            <p>Our repair crews work on the issue and update you when it's resolved.</p>
        </div>
    </div>
</div>

<div class="bg-light py-5">
    <div class="container">
        <h2 class="text-center mb-5">Common Issue Types</h2>
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h5>Potholes</h5>
                        <p>Report dangerous potholes that can damage vehicles.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-lightbulb fa-3x text-info mb-3"></i>
                        <h5>Streetlight Issues</h5>
                        <p>Report non-functional or damaged streetlights.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-road fa-3x text-danger mb-3"></i>
                        <h5>Road Cracks</h5>
                        <p>Report cracks and deteriorating road surfaces.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-water fa-3x text-primary mb-3"></i>
                        <h5>Flooding</h5>
                        <p>Report waterlogging and drainage problems.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-sign fa-3x text-success mb-3"></i>
                        <h5>Sign Damage</h5>
                        <p>Report damaged or missing road signs.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-trash fa-3x text-secondary mb-3"></i>
                        <h5>Garbage</h5>
                        <p>Report garbage accumulation on roads.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h2>Why Use RoadCare?</h2>
            <ul class="list-unstyled">
                <li class="mb-3">
                    <i class="fas fa-check-circle text-success"></i>
                    <strong> Easy Reporting:</strong> Submit reports in just a few clicks
                </li>
                <li class="mb-3">
                    <i class="fas fa-check-circle text-success"></i>
                    <strong> Real-time Tracking:</strong> Track your report status live
                </li>
                <li class="mb-3">
                    <i class="fas fa-check-circle text-success"></i>
                    <strong> Community Impact:</strong> Help improve your neighborhood
                </li>
                <li class="mb-3">
                    <i class="fas fa-check-circle text-success"></i>
                    <strong> Transparent Process:</strong> See exactly how issues are resolved
                </li>
            </ul>
        </div>
        <div class="col-md-6 text-center">
            <i class="fas fa-mobile-alt" style="font-size: 15rem; color: #667eea; opacity: 0.2;"></i>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
