<?php
// Start session at the very beginning
session_start();

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all barangays for filter
$barangays_query = "SELECT name FROM barangays ORDER BY name";
$barangays_stmt = $db->prepare($barangays_query);
$barangays_stmt->execute();
$barangays = $barangays_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get search parameters
$selected_barangay = $_GET['barangay'] ?? '';
$search_term = $_GET['search'] ?? '';

// Build projects query with filters
$query = "
    SELECT 
        p.*,
        u.username as chairman_name,
        u.barangay,
        b.cluster
    FROM projects p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN barangays b ON u.barangay = b.name
    WHERE 1=1
";

$params = [];

if ($selected_barangay) {
    $query .= " AND u.barangay = ?";
    $params[] = $selected_barangay;
}

if ($search_term) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ? OR u.barangay LIKE ?)";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_projects = count($projects);
$ongoing_projects = array_filter($projects, fn($p) => $p['status'] === 'ongoing');
$completed_projects = array_filter($projects, fn($p) => $p['status'] === 'completed');

// Get unique barangays from results for quick filter
$result_barangays = array_unique(array_column($projects, 'barangay'));

// Get photo counts for each project
$project_photos = [];
foreach ($projects as $project) {
    $photos_query = "SELECT COUNT(*) as photo_count FROM project_status_logs WHERE project_id = ? AND image IS NOT NULL";
    $photos_stmt = $db->prepare($photos_query);
    $photos_stmt->execute([$project['id']]);
    $photo_count = $photos_stmt->fetch(PDO::FETCH_ASSOC)['photo_count'];
    $project_photos[$project['id']] = $photo_count;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SK Projects - Public View</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }
        
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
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
        
        .cluster-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
        }
        
        .btn-custom {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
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
        
        .quick-filter-barangay {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .quick-filter-barangay:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .barangay-highlight {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .user-navbar {
            color: white;
            padding: 8px 0;
            font-weight: 500;
        }
        
        .photo-badge {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            font-size: 0.7rem;
            padding: 4px 8px;
        }
        
        .gallery-btn {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            border: none;
            color: white;
        }
        
        .gallery-btn:hover {
            background: linear-gradient(135deg, #138496 0%, #5a36a8 100%);
            color: white;
            transform: translateY(-1px);
        }
        
        .public-navbar {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
        }
        
        .login-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            transition: all 0.3s ease;
        }
        
        .login-btn:hover {
            background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
            transform: translateY(-1px);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Add Back to Dashboard Button for Logged-in Users -->
    <?php
    if (isset($_SESSION['role']) && isset($_SESSION['user_id'])):
        $role = $_SESSION['role'];
        $dashboard_links = [
            'admin' => '../admin/dashboard.php',
            'chairman' => '../chairman/dashboard.php',
            'secretary' => '../secretary/dashboard.php', 
            'treasurer' => '../treasurer/dashboard.php'
        ];
        
        $role_names = [
            'admin' => 'Admin',
            'chairman' => 'SK Chairman',
            'secretary' => 'SK Secretary',
            'treasurer' => 'SK Treasurer'
        ];
        
        $role_colors = [
            'admin' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
            'chairman' => 'linear-gradient(135deg, #28a745 0%, #20c997 100%)',
            'secretary' => 'linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%)',
            'treasurer' => 'linear-gradient(135deg, #ffc107 0%, #fd7e14 100%)'
        ];
        
        $role_icons = [
            'admin' => 'user-shield',
            'chairman' => 'user-tie', 
            'secretary' => 'tasks',
            'treasurer' => 'chart-pie'
        ];
    ?>
    <div class="user-navbar" style="background: <?php echo $role_colors[$role]; ?>">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-white">
                            <i class="fas fa-<?php echo $role_icons[$role]; ?> me-2"></i>
                            You are logged in as <?php echo $role_names[$role]; ?>
                            <?php if (isset($_SESSION['barangay']) && $_SESSION['barangay']): ?>
                                <span class="badge bg-light text-dark ms-2">
                                    <i class="fas fa-building me-1"></i>
                                    <?php echo $_SESSION['barangay']; ?>
                                </span>
                            <?php endif; ?>
                        </span>
                        <a href="<?php echo $dashboard_links[$role]; ?>" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Public Navigation with Login Button -->
    <nav class="navbar navbar-expand-lg navbar-dark public-navbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="projects.php">
                <i class="fas fa-university me-2"></i>SK Projects Portal
            </a>
            
            <div class="navbar-nav ms-auto">
                <div class="d-flex align-items-center gap-3">
                    <a class="nav-link text-white" href="projects.php">
                        <i class="fas fa-grid me-1"></i>All Projects
                    </a>
                    <a href="../login.php" class="btn login-btn">
                        <i class="fas fa-sign-in-alt me-2"></i>SK Official Login
                    </a>
                </div>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-3">SK Projects Transparency Portal</h1>
                    <p class="lead mb-4">Track and monitor Sangguniang Kabataan projects in your barangay</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-project-diagram me-1"></i>
                            <?php echo $total_projects; ?> Total Projects
                        </span>
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-spinner me-1"></i>
                            <?php echo count($ongoing_projects); ?> Ongoing
                        </span>
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-check-circle me-1"></i>
                            <?php echo count($completed_projects); ?> Completed
                        </span>
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-camera me-1"></i>
                            <?php echo array_sum($project_photos); ?> Progress Photos
                        </span>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <i class="fas fa-university fa-8x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Barangay Highlight (Shows when barangay is selected) -->
        <?php if ($selected_barangay): ?>
        <div class="barangay-highlight">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3 class="mb-2">
                        <i class="fas fa-building me-2"></i>
                        Projects in <?php echo htmlspecialchars($selected_barangay); ?>
                    </h3>
                    <p class="mb-0">
                        Showing <?php echo count($projects); ?> projects from <?php echo htmlspecialchars($selected_barangay); ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="projects.php" class="btn btn-light btn-custom">
                        <i class="fas fa-times me-2"></i>View All Projects
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Search and Filter Section -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-body p-4">
                <form method="GET" action="" id="searchForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Filter by Barangay</label>
                            <select class="form-select filter-btn" name="barangay" id="barangaySelect" onchange="this.form.submit()">
                                <option value="">All Barangays</option>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?php echo htmlspecialchars($barangay['name']); ?>" 
                                        <?php echo ($selected_barangay == $barangay['name']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($barangay['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">
                                <?php if ($selected_barangay): ?>
                                    Search Projects in <?php echo htmlspecialchars($selected_barangay); ?>
                                <?php else: ?>
                                    Search All Projects
                                <?php endif; ?>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control search-box border-start-0" name="search" 
                                       value="<?php echo htmlspecialchars($search_term); ?>" 
                                       placeholder="Search project name, description, or barangay...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-custom-primary btn-custom w-100">
                                <i class="fas fa-filter me-2"></i>Search
                            </button>
                        </div>
                    </div>
                </form>
                
                <!-- Quick Filter Barangays (Shows when there are results) -->
                <?php if (count($result_barangays) > 0 && !$selected_barangay): ?>
                <div class="mt-4">
                    <label class="form-label fw-bold mb-3">Quick Filter by Barangay:</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($result_barangays as $barangay): ?>
                            <?php if ($barangay): ?>
                                <a href="?barangay=<?php echo urlencode($barangay); ?>&search=<?php echo urlencode($search_term); ?>" 
                                   class="btn btn-outline-primary quick-filter-barangay">
                                    <i class="fas fa-building me-1"></i>
                                    <?php echo htmlspecialchars($barangay); ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($selected_barangay || $search_term): ?>
                <div class="mt-3">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <small class="text-muted">Active filters:</small>
                        <?php if ($selected_barangay): ?>
                            <span class="badge bg-primary">
                                Barangay: <?php echo htmlspecialchars($selected_barangay); ?>
                                <a href="?search=<?php echo urlencode($search_term); ?>" class="text-white ms-1">
                                    <i class="fas fa-times"></i>
                                </a>
                            </span>
                        <?php endif; ?>
                        <?php if ($search_term): ?>
                            <span class="badge bg-info">
                                Search: "<?php echo htmlspecialchars($search_term); ?>"
                                <a href="?barangay=<?php echo urlencode($selected_barangay); ?>" class="text-white ms-1">
                                    <i class="fas fa-times"></i>
                                </a>
                            </span>
                        <?php endif; ?>
                        <?php if ($selected_barangay || $search_term): ?>
                            <a href="projects.php" class="btn btn-sm btn-outline-secondary">
                                Clear All
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Projects Statistics -->
        <?php if ($selected_barangay && count($projects) > 0): ?>
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card border-0 bg-primary text-white">
                    <div class="card-body text-center">
                        <h3 class="mb-1"><?php echo count($projects); ?></h3>
                        <p class="mb-0">Total Projects</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card border-0 bg-warning text-white">
                    <div class="card-body text-center">
                        <h3 class="mb-1"><?php echo count($ongoing_projects); ?></h3>
                        <p class="mb-0">Ongoing</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card border-0 bg-success text-white">
                    <div class="card-body text-center">
                        <h3 class="mb-1"><?php echo count($completed_projects); ?></h3>
                        <p class="mb-0">Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card border-0 bg-info text-white">
                    <div class="card-body text-center">
                        <h3 class="mb-1"><?php echo array_sum($project_photos); ?></h3>
                        <p class="mb-0">Progress Photos</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Projects Grid -->
        <div class="row">
            <?php if (count($projects) > 0): ?>
                <?php foreach ($projects as $project): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card project-card border h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="card-title text-primary mb-0">
                                        <?php echo htmlspecialchars($project['name']); ?>
                                    </h5>
                                    <div class="d-flex align-items-center gap-1">
                                        <?php if ($project_photos[$project['id']] > 0): ?>
                                            <span class="photo-badge rounded-pill">
                                                <i class="fas fa-camera me-1"></i>
                                                <?php echo $project_photos[$project['id']]; ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php
                                        $status_badges = [
                                            'pending' => ['class' => 'bg-warning', 'icon' => 'clock', 'text' => 'Pending'],
                                            'ongoing' => ['class' => 'bg-primary', 'icon' => 'spinner', 'text' => 'Ongoing'],
                                            'completed' => ['class' => 'bg-success', 'icon' => 'check-circle', 'text' => 'Completed']
                                        ];
                                        $status = $project['status'];
                                        ?>
                                        <span class="badge status-badge <?php echo $status_badges[$status]['class']; ?>">
                                            <i class="fas fa-<?php echo $status_badges[$status]['icon']; ?> me-1"></i>
                                            <?php echo $status_badges[$status]['text']; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <p class="card-text text-muted mb-3">
                                    <?php echo htmlspecialchars($project['description']); ?>
                                </p>
                                
                                <div class="project-details mb-3">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-money-bill-wave text-success me-2"></i>
                                                <div>
                                                    <small class="text-muted d-block">Budget</small>
                                                    <strong class="text-success">₱<?php echo number_format($project['allocated_budget'], 0); ?></strong>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar text-primary me-2"></i>
                                                <div>
                                                    <small class="text-muted d-block">Created</small>
                                                    <strong><?php echo date('M d, Y', strtotime($project['created_at'])); ?></strong>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="project-meta mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted">
                                                <i class="fas fa-user-tie me-1"></i>
                                                <?php echo htmlspecialchars($project['chairman_name']); ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-building me-1"></i>
                                                <a href="?barangay=<?php echo urlencode($project['barangay']); ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($project['barangay']); ?>
                                                </a>
                                            </small>
                                            <?php if ($project['cluster']): ?>
                                                <small class="text-muted">
                                                    <span class="badge cluster-badge bg-secondary">
                                                        <?php echo $project['cluster']; ?>
                                                    </span>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Gallery Button Section -->
                                <div class="d-flex gap-2 mt-3">
                                    <a href="project_gallery.php?id=<?php echo $project['id']; ?>" 
                                       class="btn gallery-btn btn-sm flex-fill">
                                        <i class="fas fa-images me-1"></i>
                                        <?php if ($project_photos[$project['id']] > 0): ?>
                                            View Gallery (<?php echo $project_photos[$project['id']]; ?>)
                                        <?php else: ?>
                                            View Project
                                        <?php endif; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-project-diagram fa-4x text-muted mb-4"></i>
                        <h3 class="text-muted">No Projects Found</h3>
                        <p class="text-muted mb-4">
                            <?php if ($selected_barangay || $search_term): ?>
                                No projects match your search criteria. Try adjusting your filters.
                            <?php else: ?>
                                There are no projects to display at the moment.
                            <?php endif; ?>
                        </p>
                        <?php if ($selected_barangay || $search_term): ?>
                            <a href="projects.php" class="btn btn-custom-primary btn-custom">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <footer class="mt-5 py-4 border-top">
            <div class="row">
                <div class="col-md-6">
                    <h5>SK System Transparency Portal</h5>
                    <p class="text-muted">Promoting transparency and accountability in Sangguniang Kabataan projects.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="text-muted">
                        &copy; <?php echo date('Y'); ?> SK Federation. All rights reserved.
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-submit when barangay is selected
        document.getElementById('barangaySelect').addEventListener('change', function() {
            document.getElementById('searchForm').submit();
        });

        // Focus on search input when page loads with search term
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput.value) {
                searchInput.focus();
            }
        });
    </script>
</body>
</html>