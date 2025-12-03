<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['treasurer']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get treasurer stats
$budget_query = "SELECT b.total_budget, b.used_budget FROM budgets b 
                 JOIN users u ON b.user_id = u.id 
                 WHERE u.barangay = ?";
$budget_stmt = $db->prepare($budget_query);
$budget_stmt->execute([$_SESSION['barangay']]);
$budget = $budget_stmt->fetch(PDO::FETCH_ASSOC);

$total_budget = $budget['total_budget'] ?? 0;
$used_budget = $budget['used_budget'] ?? 0;
$remaining_budget = $total_budget - $used_budget;

$project_query = "SELECT COUNT(*) as total FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE u.barangay = ?";
$project_stmt = $db->prepare($project_query);
$project_stmt->execute([$_SESSION['barangay']]);
$total_projects = $project_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// FIXED: Added table alias for status column
$expenses_query = "SELECT SUM(p.allocated_budget) as total FROM projects p 
                   JOIN users u ON p.user_id = u.id 
                   WHERE u.barangay = ? AND p.status != 'pending'";
$expenses_stmt = $db->prepare($expenses_query);
$expenses_stmt->execute([$_SESSION['barangay']]);
$total_expenses = $expenses_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get recent projects for the treasurer's barangay
$recent_projects_query = "SELECT p.*, u.username as chairman_name 
                          FROM projects p 
                          JOIN users u ON p.user_id = u.id 
                          WHERE u.barangay = ? 
                          ORDER BY p.created_at DESC 
                          LIMIT 5";
$recent_projects_stmt = $db->prepare($recent_projects_query);
$recent_projects_stmt->execute([$_SESSION['barangay']]);
$recent_projects = $recent_projects_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Treasurer Dashboard - SK System</title>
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
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .bg-gradient-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-warning {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        
        .bg-gradient-info {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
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
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            border-radius: 15px;
            color: white;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .sidebar {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 16.666667%;
            overflow-y: auto;
            height: 100vh;
        }
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
        }
        
        .main-content {
            margin-left: 16.666667%;
            width: 83.333333%;
        }
        
        .project-card {
            border-left: 4px solid #ffc107;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .project-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
        }
        
        .budget-utilization {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-4 text-center">
                    <div class="mb-3">
                        <i class="fas fa-chart-pie fa-2x text-white"></i>
                    </div>
                    <h5 class="text-white mb-1">SK System</h5>
                    <p class="text-light small mb-2">Treasurer</p>
                    <span class="badge bg-light text-dark"><?php echo $_SESSION['barangay']; ?></span>
                </div>
                <nav class="nav flex-column p-3">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a class="nav-link" href="tres_view_budget.php">
                        <i class="fas fa-chart-pie me-2"></i>Budget Overview
                    </a>
                    <a class="nav-link" href="../public_view/projects.php" target="_blank">
                        <i class="fas fa-external-link-alt me-2"></i>Public View
                    </a>
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content px-4 py-4">
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-3">Welcome, SK Treasurer! 💰</h2>
                            <p class="mb-0">Monitor your barangay's budget and track project expenses</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="bg-white text-dark rounded-pill px-4 py-2 d-inline-block">
                                <i class="fas fa-chart-pie me-2"></i>
                                <strong>SK Treasurer</strong>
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
                                        <i class="fas fa-money-bill-wave"></i>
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
                                        <i class="fas fa-chart-line"></i>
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
                                        <h5 class="card-title text-muted mb-2">Total Projects</h5>
                                        <h2 class="mb-0"><?php echo $total_projects; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-info text-white">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Budget Summary -->
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="budget-utilization">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h4 class="mb-3">Budget Utilization</h4>
                                    <div class="row text-center mb-4">
                                        <div class="col-4">
                                            <div class="border-end">
                                                <h3 class="text-primary">₱<?php echo number_format($total_budget, 0); ?></h3>
                                                <p class="text-muted mb-0">Total Allocation</p>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="border-end">
                                                <h3 class="text-warning">₱<?php echo number_format($used_budget, 0); ?></h3>
                                                <p class="text-muted mb-0">Funds Utilized</p>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <h3 class="text-success">₱<?php echo number_format($remaining_budget, 0); ?></h3>
                                            <p class="text-muted mb-0">Available Balance</p>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="fw-bold">Budget Utilization Progress</span>
                                            <span class="fw-bold"><?php echo $total_budget > 0 ? number_format(($used_budget/$total_budget)*100, 1) : 0; ?>% Used</span>
                                        </div>
                                        <div class="progress" style="height: 12px;">
                                            <div class="progress-bar bg-warning" role="progressbar" 
                                                 style="width: <?php echo $total_budget > 0 ? ($used_budget/$total_budget)*100 : 0; ?>%"
                                                 aria-valuenow="<?php echo $total_budget > 0 ? ($used_budget/$total_budget)*100 : 0; ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="bg-white rounded p-4 shadow-sm">
                                        <h4 class="text-success mb-2">₱<?php echo number_format($remaining_budget, 0); ?></h4>
                                        <p class="text-muted mb-3">Available for New Projects</p>
                                        <div class="small text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            <?php echo $total_projects; ?> active projects
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Projects -->
                    <div class="col-lg-8">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">
                                    <i class="fas fa-list-alt me-2"></i>Recent Projects
                                </h4>
                                <a href="../public_view/projects.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye me-1"></i>View All
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_projects) > 0): ?>
                                    <?php foreach ($recent_projects as $project): ?>
                                        <div class="card project-card border mb-3">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="card-title mb-1"><?php echo htmlspecialchars($project['name']); ?></h6>
                                                        <p class="text-muted small mb-2">
                                                            <?php echo htmlspecialchars($project['description']); ?>
                                                        </p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="text-success fw-bold">
                                                                <i class="fas fa-money-bill-wave me-1"></i>
                                                                ₱<?php echo number_format($project['allocated_budget'], 0); ?>
                                                            </span>
                                                            <small class="text-muted">
                                                                <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="ms-3">
                                                        <?php
                                                        $status_badge = [
                                                            'pending' => 'bg-warning',
                                                            'ongoing' => 'bg-primary', 
                                                            'completed' => 'bg-success'
                                                        ];
                                                        ?>
                                                        <span class="badge <?php echo $status_badge[$project['status']]; ?> status-badge">
                                                            <?php echo ucfirst($project['status']); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No projects found for your barangay</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="col-lg-4">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="mb-0">Quick Actions</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <a href="view_budget.php" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-primary text-white mx-auto">
                                                        <i class="fas fa-chart-pie"></i>
                                                    </div>
                                                    <h5 class="card-title">Budget Overview</h5>
                                                    <p class="card-text text-muted small">View detailed budget analysis and reports</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <a href="../public_view/projects.php" target="_blank" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-success text-white mx-auto">
                                                        <i class="fas fa-eye"></i>
                                                    </div>
                                                    <h5 class="card-title">Public Transparency</h5>
                                                    <p class="card-text text-muted small">View public project information</p>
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