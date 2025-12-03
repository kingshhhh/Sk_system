<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['admin']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all SK Chairmen with their projects and budgets
$chairmen_query = "
    SELECT 
        u.id,
        u.username,
        u.barangay,
        b.cluster,
        COUNT(p.id) as project_count,
        SUM(p.allocated_budget) as total_project_budget,
        COALESCE(bg.total_budget, 0) as allocated_budget,
        COALESCE(bg.used_budget, 0) as used_budget,
        (COALESCE(bg.total_budget, 0) - COALESCE(bg.used_budget, 0)) as remaining_budget
    FROM users u 
    LEFT JOIN projects p ON u.id = p.user_id 
    LEFT JOIN budgets bg ON u.id = bg.user_id
    LEFT JOIN barangays b ON u.barangay = b.name
    WHERE u.role = 'chairman' 
    GROUP BY u.id, u.username, u.barangay, b.cluster, bg.total_budget, bg.used_budget
    ORDER BY b.cluster, u.barangay
";
$chairmen_stmt = $db->prepare($chairmen_query);
$chairmen_stmt->execute();
$all_chairmen = $chairmen_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_chairmen = count($all_chairmen);
$total_projects = array_sum(array_column($all_chairmen, 'project_count'));
$total_allocated_budget = array_sum(array_column($all_chairmen, 'allocated_budget'));
$total_used_budget = array_sum(array_column($all_chairmen, 'used_budget'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View SK Chairmen - SK System</title>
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
        
        .chairman-card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid #667eea;
        }
        
        .chairman-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .cluster-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
        }
        
        .progress {
            height: 8px;
            border-radius: 4px;
        }
        
        .budget-progress {
            background-color: #e9ecef;
        }
        
        .action-btn {
            padding: 6px 12px;
            font-size: 0.875rem;
        }
        
        .search-box {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .search-box:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .filter-btn {
            border-radius: 10px;
        }
        
        .cluster-section {
            margin-bottom: 2rem;
        }
        
        .cluster-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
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
                        <i class="fas fa-user-tie me-2"></i>View SK Chairmen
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
                    <div>
                        <h2 class="mb-1">SK Chairmen Management</h2>
                        <p class="text-muted mb-0">Monitor all SK Chairmen and their projects</p>
                    </div>
                    <a href="dashboard.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Statistics -->
                <div class="row mb-5">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Total Chairmen</h5>
                                        <h2 class="mb-0"><?php echo $total_chairmen; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-primary text-white">
                                        <i class="fas fa-user-tie"></i>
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
                                    <div class="stat-icon bg-gradient-warning text-white">
                                        <i class="fas fa-project-diagram"></i>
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
                                        <h5 class="card-title text-muted mb-2">Total Budget</h5>
                                        <h2 class="mb-0">₱<?php echo number_format($total_allocated_budget, 0); ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-success text-white">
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
                                        <h5 class="card-title text-muted mb-2">Budget Used</h5>
                                        <h2 class="mb-0">₱<?php echo number_format($total_used_budget, 0); ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-info text-white">
                                        <i class="fas fa-chart-pie"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="card border-0 mb-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                    <input type="text" class="form-control search-box border-start-0" id="searchInput" placeholder="Search barangay or chairman...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select filter-btn" id="clusterFilter">
                                    <option value="">All Clusters</option>
                                    <option value="Poblacion">Poblacion</option>
                                    <option value="Eastern">Eastern</option>
                                    <option value="Western">Western</option>
                                    <option value="San Antonio">San Antonio</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select filter-btn" id="budgetFilter">
                                    <option value="">All Budget Status</option>
                                    <option value="has_budget">Has Budget</option>
                                    <option value="no_budget">No Budget</option>
                                    <option value="has_projects">Has Projects</option>
                                    <option value="no_projects">No Projects</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SK Chairmen List by Cluster -->
                <div id="chairmenContainer">
                    <?php
                    // Group chairmen by cluster
                    $clusters = [
                        'Poblacion' => [],
                        'Eastern' => [],
                        'Western' => [],
                        'San Antonio' => []
                    ];
                    
                    foreach ($all_chairmen as $chairman) {
                        $cluster = $chairman['cluster'] ?? 'Unknown';
                        if (isset($clusters[$cluster])) {
                            $clusters[$cluster][] = $chairman;
                        }
                    }
                    
                    foreach ($clusters as $clusterName => $clusterChairmen):
                        if (count($clusterChairmen) > 0):
                    ?>
                    <div class="cluster-section" data-cluster="<?php echo $clusterName; ?>">
                        <div class="cluster-header">
                            <h4 class="mb-1">
                                <i class="fas fa-map-marker-alt me-2"></i><?php echo $clusterName; ?> Cluster
                            </h4>
                            <p class="mb-0 text-muted">
                                <?php echo count($clusterChairmen); ?> SK Chairmen • 
                                <?php 
                                $clusterProjects = array_sum(array_column($clusterChairmen, 'project_count'));
                                $clusterBudget = array_sum(array_column($clusterChairmen, 'allocated_budget'));
                                ?>
                                <?php echo $clusterProjects; ?> Projects • ₱<?php echo number_format($clusterBudget, 0); ?> Total Budget
                            </p>
                        </div>
                        
                        <div class="row">
                            <?php foreach ($clusterChairmen as $chairman): ?>
                                <div class="col-xl-6 mb-4 chairman-item" 
                                     data-barangay="<?php echo htmlspecialchars(strtolower($chairman['barangay'])); ?>"
                                     data-username="<?php echo htmlspecialchars(strtolower($chairman['username'])); ?>"
                                     data-budget="<?php echo ($chairman['allocated_budget'] > 0) ? 'has_budget' : 'no_budget'; ?>"
                                     data-projects="<?php echo ($chairman['project_count'] > 0) ? 'has_projects' : 'no_projects'; ?>">
                                    <div class="card chairman-card border">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h5 class="card-title mb-0">
                                                            <i class="fas fa-building me-2 text-primary"></i>
                                                            <?php echo htmlspecialchars($chairman['barangay']); ?>
                                                        </h5>
                                                        <span class="badge cluster-badge bg-primary">
                                                            <?php echo $chairman['cluster']; ?>
                                                        </span>
                                                    </div>
                                                    <p class="text-muted mb-2">
                                                        <i class="fas fa-user-tie me-2"></i>
                                                        SK Chairman: <?php echo htmlspecialchars($chairman['username']); ?>
                                                    </p>
                                                    
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-6">
                                                            <div class="d-flex align-items-center">
                                                                <i class="fas fa-project-diagram text-warning me-2"></i>
                                                                <small class="text-muted">Projects:</small>
                                                                <strong class="ms-1"><?php echo $chairman['project_count']; ?></strong>
                                                            </div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="d-flex align-items-center">
                                                                <i class="fas fa-money-bill-wave text-success me-2"></i>
                                                                <small class="text-muted">Project Budget:</small>
                                                                <strong class="ms-1">₱<?php echo number_format($chairman['total_project_budget'] ?? 0, 0); ?></strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Budget Progress -->
                                                    <?php if ($chairman['allocated_budget'] > 0): ?>
                                                        <div class="mb-3">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <small class="text-muted">Budget Utilization</small>
                                                                <small class="text-muted">
                                                                    ₱<?php echo number_format($chairman['used_budget'], 0); ?> of 
                                                                    ₱<?php echo number_format($chairman['allocated_budget'], 0); ?>
                                                                </small>
                                                            </div>
                                                            <div class="progress budget-progress">
                                                                <?php 
                                                                $usage_percentage = $chairman['allocated_budget'] > 0 ? 
                                                                    ($chairman['used_budget'] / $chairman['allocated_budget']) * 100 : 0;
                                                                ?>
                                                                <div class="progress-bar bg-success" 
                                                                     role="progressbar" 
                                                                     style="width: <?php echo $usage_percentage; ?>%"
                                                                     aria-valuenow="<?php echo $usage_percentage; ?>" 
                                                                     aria-valuemin="0" 
                                                                     aria-valuemax="100">
                                                                </div>
                                                            </div>
                                                            <div class="d-flex justify-content-between align-items-center mt-1">
                                                                <small class="text-success">
                                                                    Remaining: ₱<?php echo number_format($chairman['remaining_budget'], 0); ?>
                                                                </small>
                                                                <small class="text-muted">
                                                                    <?php echo number_format($usage_percentage, 1); ?>% Used
                                                                </small>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="alert alert-warning py-2 mb-3">
                                                            <small>
                                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                                No budget allocated yet
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="d-flex gap-2">
                                                <a href="view_chairman_projects.php?id=<?php echo $chairman['id']; ?>" 
                                                   class="btn btn-primary btn-sm action-btn flex-fill">
                                                    <i class="fas fa-eye me-1"></i>View Projects
                                                </a>
                                                <a href="assign_budget.php?user_id=<?php echo $chairman['id']; ?>" 
                                                   class="btn btn-success btn-sm action-btn flex-fill">
                                                    <i class="fas fa-money-bill-wave me-1"></i>Assign Budget
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    
                    // Show message if no chairmen found
                    if ($total_chairmen == 0):
                    ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-tie fa-4x text-muted mb-4"></i>
                        <h3 class="text-muted">No SK Chairmen Found</h3>
                        <p class="text-muted mb-4">There are no SK Chairmen registered in the system yet.</p>
                        <a href="users.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Add SK Chairman
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search and Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const clusterFilter = document.getElementById('clusterFilter');
            const budgetFilter = document.getElementById('budgetFilter');
            const chairmanItems = document.querySelectorAll('.chairman-item');
            const clusterSections = document.querySelectorAll('.cluster-section');

            function filterChairmen() {
                const searchTerm = searchInput.value.toLowerCase();
                const selectedCluster = clusterFilter.value;
                const selectedBudget = budgetFilter.value;
                
                let visibleCount = 0;
                
                chairmanItems.forEach(item => {
                    const barangay = item.getAttribute('data-barangay');
                    const username = item.getAttribute('data-username');
                    const budgetStatus = item.getAttribute('data-budget');
                    const projectsStatus = item.getAttribute('data-projects');
                    const cluster = item.closest('.cluster-section').getAttribute('data-cluster');
                    
                    const matchesSearch = barangay.includes(searchTerm) || username.includes(searchTerm);
                    const matchesCluster = !selectedCluster || cluster === selectedCluster;
                    const matchesBudget = !selectedBudget || 
                                         (selectedBudget === 'has_budget' && budgetStatus === 'has_budget') ||
                                         (selectedBudget === 'no_budget' && budgetStatus === 'no_budget') ||
                                         (selectedBudget === 'has_projects' && projectsStatus === 'has_projects') ||
                                         (selectedBudget === 'no_projects' && projectsStatus === 'no_projects');
                    
                    if (matchesSearch && matchesCluster && matchesBudget) {
                        item.style.display = 'block';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                
                // Show/hide cluster sections based on visible items
                clusterSections.forEach(section => {
                    const itemsInSection = section.querySelectorAll('.chairman-item');
                    const visibleInSection = Array.from(itemsInSection).some(item => item.style.display !== 'none');
                    
                    section.style.display = visibleInSection ? 'block' : 'none';
                });
            }

            searchInput.addEventListener('input', filterChairmen);
            clusterFilter.addEventListener('change', filterChairmen);
            budgetFilter.addEventListener('change', filterChairmen);
        });
    </script>
</body>
</html>