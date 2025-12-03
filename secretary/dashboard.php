<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['secretary']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get secretary stats
$project_query = "SELECT COUNT(*) as total FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE u.barangay = ?";
$project_stmt = $db->prepare($project_query);
$project_stmt->execute([$_SESSION['barangay']]);
$total_projects = $project_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$ongoing_query = "SELECT COUNT(*) as total FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE u.barangay = ? AND p.status = 'ongoing'";
$ongoing_stmt = $db->prepare($ongoing_query);
$ongoing_stmt->execute([$_SESSION['barangay']]);
$ongoing_projects = $ongoing_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$completed_query = "SELECT COUNT(*) as total FROM projects p 
                    JOIN users u ON p.user_id = u.id 
                    WHERE u.barangay = ? AND p.status = 'completed'";
$completed_stmt = $db->prepare($completed_query);
$completed_stmt->execute([$_SESSION['barangay']]);
$completed_projects = $completed_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$updates_query = "SELECT COUNT(*) as total FROM project_status_logs psl 
                  JOIN projects p ON psl.project_id = p.id 
                  JOIN users u ON p.user_id = u.id 
                  WHERE u.barangay = ?";
$updates_stmt = $db->prepare($updates_query);
$updates_stmt->execute([$_SESSION['barangay']]);
$total_updates = $updates_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get photo count
$photos_query = "SELECT COUNT(*) as total FROM project_status_logs psl 
                 JOIN projects p ON psl.project_id = p.id 
                 JOIN users u ON p.user_id = u.id 
                 WHERE u.barangay = ? AND psl.image IS NOT NULL";
$photos_stmt = $db->prepare($photos_query);
$photos_stmt->execute([$_SESSION['barangay']]);
$total_photos = $photos_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get recent projects with photo counts
$recent_query = "SELECT p.*, u.username, 
                 (SELECT COUNT(*) FROM project_status_logs WHERE project_id = p.id AND image IS NOT NULL) as photo_count
                 FROM projects p 
                 JOIN users u ON p.user_id = u.id 
                 WHERE u.barangay = ? 
                 ORDER BY p.created_at DESC 
                 LIMIT 5";
$recent_stmt = $db->prepare($recent_query);
$recent_stmt->execute([$_SESSION['barangay']]);
$recent_projects = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activity
$activity_query = "SELECT psl.*, p.name as project_name, u.username, u.role 
                   FROM project_status_logs psl 
                   JOIN projects p ON psl.project_id = p.id 
                   JOIN users u ON psl.updated_by = u.id 
                   WHERE u.barangay = ? 
                   ORDER BY psl.created_at DESC 
                   LIMIT 5";
$activity_stmt = $db->prepare($activity_query);
$activity_stmt->execute([$_SESSION['barangay']]);
$recent_activity = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secretary Dashboard - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            --primary-color: #17a2b8;
            --secondary-color: #6f42c1;
        }
        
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
            background: var(--primary-gradient);
        }
        
        .bg-gradient-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .bg-gradient-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .bg-gradient-photo {
            background: linear-gradient(135deg, #e83e8c 0%, #6f42c1 100%);
        }
        
        .quick-action-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid #e9ecef;
        }
        
        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(23, 162, 184, 0.15);
            border-color: var(--primary-color);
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
            background: var(--primary-gradient);
            color: white;
        }
        
        .welcome-section {
            background: var(--primary-gradient);
            border-radius: 15px;
            color: white;
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            transform: rotate(45deg);
        }
        
        .sidebar {
            background: var(--primary-gradient);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 16.666667%;
            overflow-y: auto;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }
        
        .main-content {
            margin-left: 16.666667%;
            width: 83.333333%;
            min-height: 100vh;
            padding: 30px;
            background: #f8f9fa;
        }
        
        .project-card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .project-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }
        
        .btn-custom {
            border-radius: 10px;
            font-weight: 500;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-custom-primary {
            background: var(--primary-gradient);
            border: none;
            color: white;
        }
        
        .btn-custom-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
            color: white;
        }
        
        .photo-badge {
            background: linear-gradient(135deg, #e83e8c 0%, #6f42c1 100%);
            color: white;
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 10px;
        }
        
        .progress-bar-custom {
            background: var(--primary-gradient);
        }
        
        .activity-item {
            border-left: 3px solid var(--primary-color);
            padding-left: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background: rgba(23, 162, 184, 0.05);
            border-left-width: 5px;
        }
        
        .role-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 10px;
        }
        
        .secretary-badge {
            background: var(--primary-gradient);
        }
        
        .chairman-badge {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px 25px;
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
                        <div class="bg-white rounded-circle p-3 d-inline-block">
                            <i class="fas fa-tasks fa-2x" style="background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                        </div>
                    </div>
                    <h5 class="text-white mb-1">SK System</h5>
                    <p class="text-light small mb-2">Secretary Portal</p>
                    <?php if ($_SESSION['barangay']): ?>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-map-marker-alt me-1"></i>
                            <?php echo $_SESSION['barangay']; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <nav class="nav flex-column p-3">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a class="nav-link" href="sec_update_status.php">
                        <i class="fas fa-camera me-2"></i>Update Progress
                    </a>
                    <a class="nav-link" href="../public_view/projects.php" target="_blank">
                        <i class="fas fa-eye me-2"></i>Public View
                    </a>
                    <a class="nav-link" href="../public_view/project_gallery.php" target="_blank">
                        <i class="fas fa-images me-2"></i>Photo Gallery
                    </a>
                    <a class="nav-link" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-3 fw-bold">Welcome, SK Secretary! 📝</h2>
                            <p class="mb-0 fs-5">Documenting progress and ensuring transparency in <?php echo $_SESSION['barangay']; ?></p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="bg-white text-dark rounded-pill px-4 py-2 d-inline-block shadow">
                                <i class="fas fa-tasks me-2"></i>
                                <strong>SK Secretary</strong>
                                <span class="text-muted">• <?php echo $_SESSION['barangay']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-5">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Total Projects</h5>
                                        <h2 class="mb-0 text-dark"><?php echo $total_projects; ?></h2>
                                        <small class="text-muted">In your barangay</small>
                                    </div>
                                    <div class="stat-icon bg-gradient-primary text-white">
                                        <i class="fas fa-project-diagram"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Active Projects</h5>
                                        <h2 class="mb-0 text-warning"><?php echo $ongoing_projects; ?></h2>
                                        <small class="text-muted">Currently ongoing</small>
                                    </div>
                                    <div class="stat-icon bg-gradient-warning text-white">
                                        <i class="fas fa-spinner"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Progress Photos</h5>
                                        <h2 class="mb-0 text-info"><?php echo $total_photos; ?></h2>
                                        <small class="text-muted">Documented updates</small>
                                    </div>
                                    <div class="stat-icon bg-gradient-photo text-white">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-muted mb-2">Status Updates</h5>
                                        <h2 class="mb-0 text-success"><?php echo $total_updates; ?></h2>
                                        <small class="text-muted">Total reports</small>
                                    </div>
                                    <div class="stat-icon bg-gradient-success text-white">
                                        <i class="fas fa-history"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress Overview -->
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="card border-0">
                            <div class="card-header">
                                <h4 class="mb-0">
                                    <i class="fas fa-chart-line me-2"></i>Projects Overview
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <div class="mb-4">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="fw-bold">Overall Progress Rate</span>
                                                <span class="fw-bold text-primary">
                                                    <?php
                                                    $completion_rate = $total_projects > 0 ? ($completed_projects / $total_projects) * 100 : 0;
                                                    echo number_format($completion_rate, 1); 
                                                    ?>%
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 12px; border-radius: 10px;">
                                                <div class="progress-bar progress-bar-custom" 
                                                     style="width: <?php echo $completion_rate; ?>%; border-radius: 10px;">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row text-center">
                                            <div class="col-4">
                                                <div class="border-end">
                                                    <h5 class="text-primary mb-1"><?php echo $total_projects; ?></h5>
                                                    <small class="text-muted">Total</small>
                                                </div>
                                            </div>
                                            <div class="col-4">
                                                <div class="border-end">
                                                    <h5 class="text-warning mb-1"><?php echo $ongoing_projects; ?></h5>
                                                    <small class="text-muted">In Progress</small>
                                                </div>
                                            </div>
                                            <div class="col-4">
                                                <h5 class="text-success mb-1"><?php echo $completed_projects; ?></h5>
                                                <small class="text-muted">Completed</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <div class="bg-light rounded p-4 border">
                                            <i class="fas fa-tasks fa-3x mb-3" style="color: var(--primary-color);"></i>
                                            <h4 class="text-primary mb-1"><?php echo $total_updates; ?></h4>
                                            <small class="text-muted">Status Updates</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="card border-0">
                            <div class="card-header">
                                <h4 class="mb-0">
                                    <i class="fas fa-bolt me-2"></i>Quick Actions
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="update_status.php" class="text-decoration-none">
                                            <div class="card quick-action-card">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon mx-auto">
                                                        <i class="fas fa-camera"></i>
                                                    </div>
                                                    <h5 class="card-title">Update Progress</h5>
                                                    <p class="card-text text-muted small">Add photos and status updates</p>
                                                    <small class="text-primary">Add documentation →</small>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="../public_view/projects.php" target="_blank" class="text-decoration-none">
                                            <div class="card quick-action-card">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon mx-auto">
                                                        <i class="fas fa-eye"></i>
                                                    </div>
                                                    <h5 class="card-title">Public Portal</h5>
                                                    <p class="card-text text-muted small">View public project display</p>
                                                    <small class="text-primary">View transparency →</small>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="../public_view/project_gallery.php" target="_blank" class="text-decoration-none">
                                            <div class="card quick-action-card">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon mx-auto">
                                                        <i class="fas fa-images"></i>
                                                    </div>
                                                    <h5 class="card-title">Photo Gallery</h5>
                                                    <p class="card-text text-muted small">Browse progress photos</p>
                                                    <small class="text-primary">View gallery →</small>
                                                </div>
                                            </div>
                                        </a>
                                    </div>

                                    <div class="col-xl-3 col-md-6 mb-4">
                                        <a href="update_status.php" class="text-decoration-none">
                                            <div class="card quick-action-card">
                                                <div class="card-body text-center p-4">
                                                    <div class="action-icon mx-auto">
                                                        <i class="fas fa-chart-bar"></i>
                                                    </div>
                                                    <h5 class="card-title">Reports</h5>
                                                    <p class="card-text text-muted small">Generate progress reports</p>
                                                    <small class="text-primary">View analytics →</small>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Projects & Activity -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-0">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">
                                    <i class="fas fa-project-diagram me-2"></i>Recent Projects
                                </h4>
                                <a href="../public_view/projects.php" target="_blank" class="btn btn-primary btn-sm">
                                    View All
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_projects) > 0): ?>
                                    <?php foreach ($recent_projects as $project): ?>
                                        <div class="card project-card mb-3">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($project['name']); ?></h6>
                                                        <p class="mb-2 text-muted small">By: <?php echo htmlspecialchars($project['username']); ?></p>
                                                        <div class="d-flex gap-2 align-items-center">
                                                            <?php
                                                            $status_badges = [
                                                                'pending' => ['class' => 'bg-warning', 'icon' => 'clock', 'text' => 'Planning'],
                                                                'ongoing' => ['class' => 'bg-primary', 'icon' => 'spinner', 'text' => 'In Progress'],
                                                                'completed' => ['class' => 'bg-success', 'icon' => 'check-circle', 'text' => 'Completed']
                                                            ];
                                                            $status = $project['status'];
                                                            ?>
                                                            <span class="badge status-badge <?php echo $status_badges[$status]['class']; ?>">
                                                                <i class="fas fa-<?php echo $status_badges[$status]['icon']; ?> me-1"></i>
                                                                <?php echo $status_badges[$status]['text']; ?>
                                                            </span>
                                                            <?php if ($project['photo_count'] > 0): ?>
                                                                <span class="photo-badge">
                                                                    <i class="fas fa-camera me-1"></i>
                                                                    <?php echo $project['photo_count']; ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <a href="update_status.php?project_id=<?php echo $project['id']; ?>" 
                                                       class="btn btn-outline-primary btn-sm ms-3">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No projects in your barangay yet</p>
                                        <small class="text-muted">Projects will appear here once created by SK Chairman</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-md-6">
                        <div class="card border-0">
                            <div class="card-header">
                                <h4 class="mb-0">
                                    <i class="fas fa-history me-2"></i>Recent Activity
                                </h4>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_activity) > 0): ?>
                                    <?php foreach ($recent_activity as $activity): ?>
                                        <div class="activity-item">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <span class="badge role-badge <?php echo $activity['role'] == 'secretary' ? 'secretary-badge' : 'chairman-badge'; ?>">
                                                    <i class="fas fa-<?php echo $activity['role'] == 'secretary' ? 'tasks' : 'user-tie'; ?> me-1"></i>
                                                    <?php echo ucfirst($activity['role']); ?>
                                                </span>
                                                <small class="text-muted">
                                                    <?php echo date('M d, h:i A', strtotime($activity['created_at'])); ?>
                                                </small>
                                            </div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($activity['project_name']); ?></h6>
                                            <p class="mb-1 text-muted small"><?php echo htmlspecialchars($activity['description']); ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($activity['username']); ?>
                                                </small>
                                                <?php if ($activity['image']): ?>
                                                    <small class="text-info">
                                                        <i class="fas fa-camera me-1"></i>With Photo
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No recent activity</p>
                                        <small class="text-muted">Updates will appear here once documented</small>
                                    </div>
                                <?php endif; ?>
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