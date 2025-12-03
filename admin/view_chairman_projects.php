<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['admin']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get chairman ID from URL
$chairman_id = $_GET['id'] ?? 0;

if (!$chairman_id) {
    header("Location: view_chairmen.php");
    exit();
}

// Get chairman details
$chairman_query = "
    SELECT u.id, u.username, u.barangay, b.cluster,
           COALESCE(bg.total_budget, 0) as allocated_budget,
           COALESCE(bg.used_budget, 0) as used_budget,
           (COALESCE(bg.total_budget, 0) - COALESCE(bg.used_budget, 0)) as remaining_budget
    FROM users u 
    LEFT JOIN budgets bg ON u.id = bg.user_id
    LEFT JOIN barangays b ON u.barangay = b.name
    WHERE u.id = ? AND u.role = 'chairman'
";
$chairman_stmt = $db->prepare($chairman_query);
$chairman_stmt->execute([$chairman_id]);
$chairman = $chairman_stmt->fetch(PDO::FETCH_ASSOC);

if (!$chairman) {
    header("Location: view_chairmen.php");
    exit();
}

// Get projects for this chairman
$projects_query = "
    SELECT p.*, 
           COUNT(psl.id) as status_updates,
           (SELECT psl2.status_date FROM project_status_logs psl2 
            WHERE psl2.project_id = p.id 
            ORDER BY psl2.created_at DESC LIMIT 1) as last_update
    FROM projects p 
    LEFT JOIN project_status_logs psl ON p.id = psl.project_id
    WHERE p.user_id = ?
    GROUP BY p.id
    ORDER BY p.created_at DESC
";
$projects_stmt = $db->prepare($projects_query);
$projects_stmt->execute([$chairman_id]);
$projects = $projects_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get project statistics
$total_projects = count($projects);
$ongoing_projects = array_filter($projects, fn($p) => $p['status'] === 'ongoing');
$completed_projects = array_filter($projects, fn($p) => $p['status'] === 'completed');
$pending_projects = array_filter($projects, fn($p) => $p['status'] === 'pending');
$total_project_budget = array_sum(array_column($projects, 'allocated_budget'));

// Get project status logs for recent activity
$recent_activity_query = "
    SELECT psl.*, p.name as project_name, u.username as updated_by_name
    FROM project_status_logs psl
    JOIN projects p ON psl.project_id = p.id
    JOIN users u ON psl.updated_by = u.id
    WHERE p.user_id = ?
    ORDER BY psl.created_at DESC
    LIMIT 10
";
$recent_activity_stmt = $db->prepare($recent_activity_query);
$recent_activity_stmt->execute([$chairman_id]);
$recent_activities = $recent_activity_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($chairman['barangay']); ?> - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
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
        
        .bg-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .bg-gradient-success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .bg-gradient-warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
        .bg-gradient-info { background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); }
        .bg-gradient-danger { background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); }
        
        .project-card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid #667eea;
        }
        
        .project-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
        }
        
        .progress {
            height: 8px;
            border-radius: 4px;
        }
        
        .activity-item {
            border-left: 3px solid #667eea;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }
        
        .budget-highlight {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 20px;
        }
        
        .cluster-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
        }
        
        .btn-custom {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 10px 20px;
        }
        
        .btn-custom-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        
        .btn-custom-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-custom-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
        }
        
        .btn-custom-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            color: white;
        }
        
        .btn-custom-outline {
            border: 2px solid #667eea;
            color: #667eea;
            background: transparent;
        }
        
        .btn-custom-outline:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }
        
        .barangay-title {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .chairman-info {
            font-size: 1.1rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        /* Modal Styles */
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .details-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .btn-action {
            margin: 2px;
            font-size: 0.9rem;
            padding: 8px 16px;
        }
        
        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-custom {
                width: 100%;
            }
            
            .barangay-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Fixed Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-4 text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-shield fa-2x text-white"></i>
                    </div>
                    <h5 class="text-white mb-1">SK System</h5>
                    <p class="text-light small mb-2">Admin</p>
                </div>
                <nav class="nav flex-column p-3">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </a>
                    <a class="nav-link" href="assign_budget.php">
                        <i class="fas fa-money-bill-wave me-2"></i>Assign Budget
                    </a>
                    <a class="nav-link active" href="view_chairmen.php">
                        <i class="fas fa-user-tie me-2"></i>SK Chairmen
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
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="flex-grow-1">
                        <nav aria-label="breadcrumb" class="mb-3">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="view_chairmen.php" class="text-decoration-none">SK Chairmen</a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($chairman['barangay']); ?></li>
                            </ol>
                        </nav>
                        
                        <h1 class="barangay-title">
                            <i class="fas fa-building me-3"></i>
                            <?php echo htmlspecialchars($chairman['barangay']); ?>
                        </h1>
                        
                        <div class="chairman-info">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <span class="d-flex align-items-center">
                                    <i class="fas fa-user-tie me-2 text-primary"></i>
                                    <strong>SK Chairman:</strong> 
                                    <span class="ms-1"><?php echo htmlspecialchars($chairman['username']); ?></span>
                                </span>
                                <span class="d-flex align-items-center">
                                    <i class="fas fa-map-marker-alt me-2 text-success"></i>
                                    <strong>Cluster:</strong>
                                    <span class="badge cluster-badge bg-primary ms-1"><?php echo $chairman['cluster']; ?></span>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="view_chairmen.php" class="btn btn-custom-outline btn-custom">
                            <i class="fas fa-arrow-left me-2"></i>Back to SK Chairmen
                        </a>
                        <a href="assign_budget.php?user_id=<?php echo $chairman_id; ?>" class="btn btn-custom-success btn-custom">
                            <i class="fas fa-money-bill-wave me-2"></i>Assign Budget
                        </a>
                    </div>
                </div>

                <!-- Chairman Budget Overview -->
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="budget-highlight">
                            <div class="row align-items-center">
                                <div class="col-md-3 text-center">
                                    <h3 class="text-primary mb-1">₱<?php echo number_format($chairman['allocated_budget'], 0); ?></h3>
                                    <p class="text-muted mb-0">Total Allocated Budget</p>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h3 class="text-success mb-1">₱<?php echo number_format($chairman['used_budget'], 0); ?></h3>
                                    <p class="text-muted mb-0">Budget Used</p>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h3 class="text-warning mb-1">₱<?php echo number_format($chairman['remaining_budget'], 0); ?></h3>
                                    <p class="text-muted mb-0">Remaining Budget</p>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h3 class="text-info mb-1">₱<?php echo number_format($total_project_budget, 0); ?></h3>
                                    <p class="text-muted mb-0">Total Project Budget</p>
                                </div>
                            </div>
                            <?php if ($chairman['allocated_budget'] > 0): ?>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">Budget Utilization Progress</small>
                                    <small class="text-muted">
                                        <?php 
                                        $usage_percentage = ($chairman['used_budget'] / $chairman['allocated_budget']) * 100;
                                        echo number_format($usage_percentage, 1); ?>% Used
                                    </small>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-success" 
                                         role="progressbar" 
                                         style="width: <?php echo $usage_percentage; ?>%"
                                         aria-valuenow="<?php echo $usage_percentage; ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Project Statistics -->
                <div class="row mb-5">
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-gradient-primary text-white mx-auto mb-3">
                                    <i class="fas fa-project-diagram"></i>
                                </div>
                                <h3 class="mb-1"><?php echo $total_projects; ?></h3>
                                <p class="text-muted mb-0">Total Projects</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-gradient-warning text-white mx-auto mb-3">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <h3 class="mb-1"><?php echo count($pending_projects); ?></h3>
                                <p class="text-muted mb-0">Pending</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-gradient-info text-white mx-auto mb-3">
                                    <i class="fas fa-spinner"></i>
                                </div>
                                <h3 class="mb-1"><?php echo count($ongoing_projects); ?></h3>
                                <p class="text-muted mb-0">Ongoing</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-gradient-success text-white mx-auto mb-3">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h3 class="mb-1"><?php echo count($completed_projects); ?></h3>
                                <p class="text-muted mb-0">Completed</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-gradient-danger text-white mx-auto mb-3">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <h3 class="mb-1">₱<?php echo number_format($total_project_budget, 0); ?></h3>
                                <p class="text-muted mb-0">Project Budget</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-2 col-md-4 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-gradient-info text-white mx-auto mb-3">
                                    <i class="fas fa-history"></i>
                                </div>
                                <h3 class="mb-1"><?php echo count($recent_activities); ?></h3>
                                <p class="text-muted mb-0">Recent Updates</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Projects List -->
                    <div class="col-lg-8">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">
                                    <i class="fas fa-list-alt me-2"></i>Projects List
                                </h4>
                                <span class="badge bg-primary fs-6"><?php echo $total_projects; ?> Projects</span>
                            </div>
                            <div class="card-body">
                                <?php if ($total_projects > 0): ?>
                                    <div class="row">
                                        <?php foreach ($projects as $project): ?>
                                            <div class="col-12 mb-4">
                                                <div class="card project-card border">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                                            <div class="flex-grow-1">
                                                                <h5 class="card-title mb-2 text-primary">
                                                                    <?php echo htmlspecialchars($project['name']); ?>
                                                                </h5>
                                                                <p class="text-muted mb-3">
                                                                    <?php echo htmlspecialchars($project['description']); ?>
                                                                </p>
                                                                
                                                                <div class="row g-3 mb-3">
                                                                    <div class="col-md-3">
                                                                        <div class="d-flex align-items-center">
                                                                            <i class="fas fa-money-bill-wave text-success me-2"></i>
                                                                            <div>
                                                                                <small class="text-muted d-block">Budget</small>
                                                                                <strong class="text-success">₱<?php echo number_format($project['allocated_budget'], 0); ?></strong>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <div class="d-flex align-items-center">
                                                                            <i class="fas fa-calendar text-primary me-2"></i>
                                                                            <div>
                                                                                <small class="text-muted d-block">Created</small>
                                                                                <strong><?php echo date('M d, Y', strtotime($project['created_at'])); ?></strong>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <div class="d-flex align-items-center">
                                                                            <i class="fas fa-sync-alt text-warning me-2"></i>
                                                                            <div>
                                                                                <small class="text-muted d-block">Updates</small>
                                                                                <strong><?php echo $project['status_updates']; ?></strong>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <div class="d-flex align-items-center">
                                                                            <i class="fas fa-clock text-info me-2"></i>
                                                                            <div>
                                                                                <small class="text-muted d-block">Last Update</small>
                                                                                <strong>
                                                                                    <?php 
                                                                                    if ($project['last_update']) {
                                                                                        echo date('M d, Y', strtotime($project['last_update']));
                                                                                    } else {
                                                                                        echo 'No updates';
                                                                                    }
                                                                                    ?>
                                                                                </strong>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="ms-3">
                                                                <?php
                                                                $status_badges = [
                                                                    'pending' => ['class' => 'bg-warning', 'icon' => 'clock'],
                                                                    'ongoing' => ['class' => 'bg-primary', 'icon' => 'spinner'],
                                                                    'completed' => ['class' => 'bg-success', 'icon' => 'check-circle']
                                                                ];
                                                                $status = $project['status'];
                                                                ?>
                                                                <span class="badge status-badge <?php echo $status_badges[$status]['class']; ?>">
                                                                    <i class="fas fa-<?php echo $status_badges[$status]['icon']; ?> me-1"></i>
                                                                    <?php echo ucfirst($status); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="d-flex gap-2 flex-wrap">
                                                            <!-- View Details Button -->
                                                            <button type="button" class="btn btn-custom-outline btn-action" 
                                                                    data-bs-toggle="modal" data-bs-target="#detailsModal"
                                                                    onclick="showProjectDetails(
                                                                        '<?php echo addslashes($project['name']); ?>',
                                                                        '<?php echo addslashes($project['description']); ?>',
                                                                        '<?php echo number_format($project['allocated_budget'], 0); ?>',
                                                                        '<?php echo $project['status']; ?>',
                                                                        '<?php echo date('M d, Y', strtotime($project['created_at'])); ?>',
                                                                        '<?php echo $project['status_updates']; ?>',
                                                                        '<?php echo $project['last_update'] ? date('M d, Y', strtotime($project['last_update'])) : 'No updates'; ?>'
                                                                    )">
                                                                <i class="fas fa-eye me-1"></i>View Details
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-project-diagram fa-4x text-muted mb-4"></i>
                                        <h4 class="text-muted">No Projects Found</h4>
                                        <p class="text-muted mb-4">This SK Chairman hasn't created any projects yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-lg-4">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="mb-0">
                                    <i class="fas fa-history me-2"></i>Recent Activity
                                </h4>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_activities) > 0): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_activities as $activity): ?>
                                            <div class="list-group-item activity-item border-0 px-0 py-3">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0">
                                                        <div class="bg-primary rounded-circle p-2">
                                                            <i class="fas fa-sync-alt text-white"></i>
                                                        </div>
                                                    </div>
                                                    <div class="flex-grow-1 ms-3">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['project_name']); ?></h6>
                                                        <p class="text-muted small mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                By: <?php echo htmlspecialchars($activity['updated_by_name']); ?>
                                                            </small>
                                                            <small class="text-muted">
                                                                <?php echo date('M d, Y', strtotime($activity['created_at'])); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No recent activity</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Project Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Project Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="projectDetailsContent">
                        <!-- Details will be loaded here by JavaScript -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to show project details in modal
        function showProjectDetails(name, description, budget, status, createdDate, statusUpdates, lastUpdate) {
            const statusBadges = {
                'pending': 'bg-warning',
                'ongoing': 'bg-primary',
                'completed': 'bg-success'
            };
            
            const content = `
                <div class="details-section">
                    <h4>${name}</h4>
                    <span class="badge ${statusBadges[status]}">${status.charAt(0).toUpperCase() + status.slice(1)}</span>
                </div>
                
                <div class="mb-3">
                    <h6>Description:</h6>
                    <p class="text-muted">${description}</p>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>Budget:</h6>
                        <p class="text-success fw-bold fs-5">₱${budget}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Created Date:</h6>
                        <p class="text-muted">${createdDate}</p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>Status Updates:</h6>
                        <p class="text-muted">${statusUpdates} updates</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Last Update:</h6>
                        <p class="text-muted">${lastUpdate}</p>
                    </div>
                </div>
                
                <div class="mt-3">
                    <h6>Current Status:</h6>
                    <p><span class="badge ${statusBadges[status]}">${status.charAt(0).toUpperCase() + status.slice(1)}</span></p>
                </div>
            `;
            
            document.getElementById('projectDetailsContent').innerHTML = content;
        }
    </script>
</body>
</html>