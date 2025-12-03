<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['chairman']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get chairman stats
$budget_query = "SELECT total_budget, used_budget FROM budgets WHERE user_id = ?";
$budget_stmt = $db->prepare($budget_query);
$budget_stmt->execute([$_SESSION['user_id']]);
$budget = $budget_stmt->fetch(PDO::FETCH_ASSOC);

$total_budget = $budget['total_budget'] ?? 0;
$used_budget = $budget['used_budget'] ?? 0;
$remaining_budget = $total_budget - $used_budget;

$project_query = "SELECT COUNT(*) as total FROM projects WHERE user_id = ?";
$project_stmt = $db->prepare($project_query);
$project_stmt->execute([$_SESSION['user_id']]);
$my_projects = $project_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$ongoing_query = "SELECT COUNT(*) as total FROM projects WHERE user_id = ? AND status = 'ongoing'";
$ongoing_stmt = $db->prepare($ongoing_query);
$ongoing_stmt->execute([$_SESSION['user_id']]);
$ongoing_projects = $ongoing_stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chairman Dashboard - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .bg-gradient-primary {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-success {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .bg-gradient-warning {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
        }
        
        .bg-gradient-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .quick-action-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 15px;
        }
        
        .welcome-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border-radius: 15px;
            color: white;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .progress {
            height: 8px;
            border-radius: 10px;
        }
        
        .btn-custom {
            border-radius: 10px;
            font-weight: 500;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-custom-primary {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
        }
        
        .btn-custom-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-3">Welcome, SK Chairman! 👋</h2>
                            <p class="mb-0">Manage your barangay projects and monitor your budget allocation</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="bg-white text-dark rounded-pill px-4 py-2 d-inline-block">
                                <i class="fas fa-user-tie me-2"></i>
                                <strong>SK Chairman</strong>
                                <span class="text-muted">• <?php echo $_SESSION['barangay']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-5">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Total Budget</h5>
                                        <h2 class="mb-0">₱<?php echo number_format($total_budget, 0); ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-primary text-white">
                                        <i class="fas fa-wallet"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Used Budget</h5>
                                        <h2 class="mb-0 text-warning">₱<?php echo number_format($used_budget, 0); ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-success text-white">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Remaining</h5>
                                        <h2 class="mb-0 text-success">₱<?php echo number_format($remaining_budget, 0); ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-warning text-white">
                                        <i class="fas fa-piggy-bank"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">My Projects</h5>
                                        <h2 class="mb-0"><?php echo $my_projects; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-info text-white">
                                        <i class="fas fa-project-diagram"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Budget Progress -->
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="mb-0">Budget Utilization</h4>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Budget Usage</span>
                                                <span><?php echo number_format(($used_budget/$total_budget)*100, 1); ?>%</span>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-success" role="progressbar" 
                                                     style="width: <?php echo ($total_budget > 0) ? ($used_budget/$total_budget)*100 : 0; ?>%">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row text-center">
                                            <div class="col-4">
                                                <h5 class="text-success">₱<?php echo number_format($total_budget, 0); ?></h5>
                                                <small class="text-muted">Total</small>
                                            </div>
                                            <div class="col-4">
                                                <h5 class="text-warning">₱<?php echo number_format($used_budget, 0); ?></h5>
                                                <small class="text-muted">Used</small>
                                            </div>
                                            <div class="col-4">
                                                <h5 class="text-primary">₱<?php echo number_format($remaining_budget, 0); ?></h5>
                                                <small class="text-muted">Available</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <div class="bg-light rounded-circle p-4 d-inline-block">
                                            <h3 class="text-success mb-0"><?php echo number_format(($remaining_budget/$total_budget)*100, 1); ?>%</h3>
                                            <small class="text-muted">Available</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row">
                    <div class="col-12">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="mb-0">Quick Actions</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-xl-4 col-md-6 mb-4">
                                        <a href="create_project.php" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-primary text-white mx-auto">
                                                        <i class="fas fa-plus-circle"></i>
                                                    </div>
                                                    <h5 class="card-title">Create Project</h5>
                                                    <p class="card-text text-muted small">Start a new SK project for your barangay</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-4 col-md-6 mb-4">
                                        <a href="my_projects.php" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-success text-white mx-auto">
                                                        <i class="fas fa-project-diagram"></i>
                                                    </div>
                                                    <h5 class="card-title">My Projects</h5>
                                                    <p class="card-text text-muted small">View and manage all your projects</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-4 col-md-6 mb-4">
                                        <a href="../public_view/projects.php" target="_blank" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-info text-white mx-auto">
                                                        <i class="fas fa-eye"></i>
                                                    </div>
                                                    <h5 class="card-title">Public View</h5>
                                                    <p class="card-text text-muted small">Check how your projects appear to the public</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                </div>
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