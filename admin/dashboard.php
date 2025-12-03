<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['admin']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get admin stats
$user_query = "SELECT COUNT(*) as total FROM users WHERE role != 'admin'";
$user_stmt = $db->prepare($user_query);
$user_stmt->execute();
$total_users = $user_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$project_query = "SELECT COUNT(*) as total FROM projects";
$project_stmt = $db->prepare($project_query);
$project_stmt->execute();
$total_projects = $project_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$active_sk_query = "SELECT COUNT(DISTINCT barangay) as total FROM users WHERE barangay IS NOT NULL";
$active_sk_stmt = $db->prepare($active_sk_query);
$active_sk_stmt->execute();
$active_sks = $active_sk_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get recent SK Chairmen with their projects - FIXED QUERY
$chairmen_query = "
    SELECT u.id, u.username, u.barangay, 
           COUNT(p.id) as project_count,
           COALESCE(SUM(p.allocated_budget), 0) as total_budget
    FROM users u 
    LEFT JOIN projects p ON u.id = p.user_id 
    WHERE u.role = 'chairman' 
    GROUP BY u.id, u.username, u.barangay 
    ORDER BY u.barangay
    LIMIT 5
";
$chairmen_stmt = $db->prepare($chairmen_query);
$chairmen_stmt->execute();
$recent_chairmen = $chairmen_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all barangays for dropdown
$barangays_query = "SELECT name FROM barangays ORDER BY name";
$barangays_stmt = $db->prepare($barangays_query);
$barangays_stmt->execute();
$barangays = $barangays_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get projects for selected barangay (if any)
$selected_barangay = $_GET['barangay'] ?? '';
$barangay_projects = [];
$selected_chairman = null;

if ($selected_barangay) {
    // Get chairman for selected barangay
    $chairman_query = "SELECT id, username FROM users WHERE barangay = ? AND role = 'chairman'";
    $chairman_stmt = $db->prepare($chairman_query);
    $chairman_stmt->execute([$selected_barangay]);
    $selected_chairman = $chairman_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selected_chairman) {
        // Get projects for this chairman
        $projects_query = "SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC";
        $projects_stmt = $db->prepare($projects_query);
        $projects_stmt->execute([$selected_chairman['id']]);
        $barangay_projects = $projects_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SK System</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .bg-gradient-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            color: white;
            padding: 30px;
            margin-bottom: 30px;
        }
        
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
        
        .chairman-card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .chairman-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .project-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }
        
        .project-card {
            border-left: 4px solid #667eea;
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
        
        .barangay-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .barangay-select {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .barangay-select:hover {
            background-color: #f8f9fa;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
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
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </a>
                    <a class="nav-link" href="assign_budget.php">
                        <i class="fas fa-money-bill-wave me-2"></i>Assign Budget
                    </a>
                    <a class="nav-link" href="view_chairmen.php">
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
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-3">Welcome back, Admin! 👋</h2>
                            <p class="mb-0">SK Federation Administration Dashboard - Monitor all SK units and assign budgets</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="bg-white text-dark rounded-pill px-4 py-2 d-inline-block">
                                <i class="fas fa-user-shield me-2"></i>
                                <strong>SK Federation Admin</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-5">
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Total SK Officials</h5>
                                        <h2 class="mb-0"><?php echo $total_users; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-primary text-white">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-4 col-md-6 mb-4">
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
                    
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Active SK Units</h5>
                                        <h2 class="mb-0"><?php echo $active_sks; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-gradient-info text-white">
                                        <i class="fas fa-building"></i>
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
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="users.php" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-primary text-white mx-auto">
                                                        <i class="fas fa-user-plus"></i>
                                                    </div>
                                                    <h5 class="card-title">Add SK Official</h5>
                                                    <p class="card-text text-muted small">Register new SK Chairman, Treasurer, or Secretary</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="assign_budget.php" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-success text-white mx-auto">
                                                        <i class="fas fa-hand-holding-usd"></i>
                                                    </div>
                                                    <h5 class="card-title">Assign Budget</h5>
                                                    <p class="card-text text-muted small">Allocate funds to SK units</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="view_chairmen.php" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-warning text-white mx-auto">
                                                        <i class="fas fa-user-tie"></i>
                                                    </div>
                                                    <h5 class="card-title">View SK Chairmen</h5>
                                                    <p class="card-text text-muted small">Monitor all SK Chairmen and projects</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="../public_view/projects.php" target="_blank" class="text-decoration-none">
                                            <div class="card quick-action-card border">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon bg-info text-white mx-auto">
                                                        <i class="fas fa-chart-bar"></i>
                                                    </div>
                                                    <h5 class="card-title">System Reports</h5>
                                                    <p class="card-text text-muted small">View public transparency portal</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent SK Chairmen & Activity -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">Recent SK Chairmen</h4>
                                <a href="view_chairmen.php" class="btn btn-primary btn-sm">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_chairmen) > 0): ?>
                                    <?php foreach ($recent_chairmen as $chairman): ?>
                                        <div class="card chairman-card border mb-3">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($chairman['barangay']); ?></h6>
                                                        <p class="mb-1 text-muted small">Username: <?php echo htmlspecialchars($chairman['username']); ?></p>
                                                        <div class="d-flex gap-2 mt-2">
                                                            <span class="badge bg-primary project-badge">
                                                                <i class="fas fa-project-diagram me-1"></i>
                                                                <?php echo $chairman['project_count']; ?> Projects
                                                            </span>
                                                            <?php if ($chairman['total_budget'] > 0): ?>
                                                                <span class="badge bg-success project-badge">
                                                                    <i class="fas fa-money-bill me-1"></i>
                                                                    ₱<?php echo number_format($chairman['total_budget'], 0); ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <a href="view_chairman_projects.php?id=<?php echo $chairman['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No SK Chairmen registered yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-md-6">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="mb-0">Recent Activity</h4>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex align-items-center">
                                        <div class="bg-success rounded-circle p-2 me-3">
                                            <i class="fas fa-user text-white"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">New SK Chairman registered</h6>
                                            <p class="mb-0 text-muted small">Barangay 3 - Just now</p>
                                        </div>
                                    </div>
                                    <div class="list-group-item d-flex align-items-center">
                                        <div class="bg-primary rounded-circle p-2 me-3">
                                            <i class="fas fa-money-bill text-white"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">Budget allocated to Barangay 1</h6>
                                            <p class="mb-0 text-muted small">₱200,000 - 2 hours ago</p>
                                        </div>
                                    </div>
                                    <div class="list-group-item d-flex align-items-center">
                                        <div class="bg-warning rounded-circle p-2 me-3">
                                            <i class="fas fa-project-diagram text-white"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">New project created</h6>
                                            <p class="mb-0 text-muted small">Basketball Court Repair - Today</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barangay Project Viewer -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card border-0">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="mb-0">
                                    <i class="fas fa-search me-2"></i>Barangay Project Viewer
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-8">
                                        <label for="barangay" class="form-label">Select Barangay</label>
                                        <select class="form-select" id="barangay" name="barangay" onchange="loadBarangayProjects(this.value)">
                                            <option value="">Choose a barangay...</option>
                                            <?php foreach ($barangays as $barangay): ?>
                                                <option value="<?php echo htmlspecialchars($barangay['name']); ?>" 
                                                    <?php echo ($selected_barangay == $barangay['name']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($barangay['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-outline-secondary w-100" onclick="clearBarangaySelection()">
                                            <i class="fas fa-times me-2"></i>Clear
                                        </button>
                                    </div>
                                </div>

                                <div id="barangayProjectsContainer">
                                    <?php if ($selected_barangay): ?>
                                        <div class="mt-4">
                                            <?php if ($selected_chairman): ?>
                                                <!-- Barangay Header -->
                                                <div class="barangay-header">
                                                    <div class="row align-items-center">
                                                        <div class="col-md-8">
                                                            <h4 class="mb-2">
                                                                <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($selected_barangay); ?>
                                                            </h4>
                                                            <p class="mb-0">
                                                                <i class="fas fa-user-tie me-2"></i>
                                                                SK Chairman: <?php echo htmlspecialchars($selected_chairman['username']); ?>
                                                            </p>
                                                        </div>
                                                        <div class="col-md-4 text-end">
                                                            <span class="badge bg-light text-dark fs-6">
                                                                <i class="fas fa-project-diagram me-1"></i>
                                                                <?php echo count($barangay_projects); ?> Projects
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Projects List -->
                                                <?php if (count($barangay_projects) > 0): ?>
                                                    <div class="row">
                                                        <?php foreach ($barangay_projects as $project): ?>
                                                            <div class="col-lg-6 mb-3">
                                                                <div class="card project-card border">
                                                                    <div class="card-body">
                                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                                            <h6 class="card-title mb-0"><?php echo htmlspecialchars($project['name']); ?></h6>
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
                                                                        
                                                                        <p class="card-text text-muted small mb-2">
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
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-center py-5">
                                                        <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                                                        <h5 class="text-muted">No Projects Found</h5>
                                                        <p class="text-muted">This barangay doesn't have any projects yet.</p>
                                                    </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div class="alert alert-warning text-center py-4">
                                                    <i class="fas fa-user-slash fa-2x mb-3"></i>
                                                    <h5>No SK Chairman Found</h5>
                                                    <p class="mb-0">This barangay doesn't have an assigned SK Chairman yet.</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadBarangayProjects(barangay) {
            if (barangay) {
                // Redirect to same page with barangay parameter
                window.location.href = 'dashboard.php?barangay=' + encodeURIComponent(barangay);
            }
        }

        function clearBarangaySelection() {
            // Clear the selection and reload page without parameters
            window.location.href = 'dashboard.php';
        }

        // Auto-scroll to barangay projects if barangay is selected
        document.addEventListener('DOMContentLoaded', function() {
            const selectedBarangay = '<?php echo $selected_barangay; ?>';
            if (selectedBarangay) {
                document.getElementById('barangayProjectsContainer').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    </script>
</body>
</html>