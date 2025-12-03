<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SK Budget & Project Monitoring System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            color: white;
        }
        .feature-card {
            transition: transform 0.3s;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">SK Budget & Project Monitoring System</h1>
                    <p class="lead mb-4">Streamline your barangay projects and budget management with our modern monitoring system.</p>
                    <a href="login.php" class="btn btn-light btn-lg me-3">Login</a>
                    <a href="public_view/projects.php" class="btn btn-outline-light btn-lg">View Public Projects</a>
                </div>
                <div class="col-lg-6">
                    <div class="row mt-5 mt-lg-0">
                        <div class="col-md-6 mb-4">
                            <div class="card feature-card text-center p-4">
                                <i class="fas fa-chart-pie fa-3x text-primary mb-3"></i>
                                <h5>Budget Management</h5>
                                <p class="text-muted">Track and manage SK budgets efficiently</p>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="card feature-card text-center p-4">
                                <i class="fas fa-project-diagram fa-3x text-success mb-3"></i>
                                <h5>Project Monitoring</h5>
                                <p class="text-muted">Monitor project progress in real-time</p>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="card feature-card text-center p-4">
                                <i class="fas fa-calendar-alt fa-3x text-info mb-3"></i>
                                <h5>Status Updates</h5>
                                <p class="text-muted">Daily project status updates with photos</p>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="card feature-card text-center p-4">
                                <i class="fas fa-eye fa-3x text-warning mb-3"></i>
                                <h5>Public Transparency</h5>
                                <p class="text-muted">Public viewing of projects and progress</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>