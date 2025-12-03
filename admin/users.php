<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['admin']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all barangays for dropdown
$barangays_query = "SELECT name FROM barangays ORDER BY name";
$barangays_stmt = $db->prepare($barangays_query);
$barangays_stmt->execute();
$barangays = $barangays_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filter parameters
$selected_barangay = $_GET['barangay'] ?? '';
$selected_role = $_GET['role'] ?? '';
$search_query = $_GET['search'] ?? '';

// Build WHERE conditions for filtering
$where_conditions = ["u.role != 'admin'"];
$params = [];

if ($selected_barangay) {
    $where_conditions[] = "u.barangay = ?";
    $params[] = $selected_barangay;
}

if ($selected_role) {
    $where_conditions[] = "u.role = ?";
    $params[] = $selected_role;
}

if ($search_query) {
    $where_conditions[] = "(u.username LIKE ? OR u.barangay LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_clause = implode(' AND ', $where_conditions);

// Add new user
if ($_POST && isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    $role = $_POST['role'];
    $barangay = $_POST['barangay'];
    
    // CHECK IF SK CHAIRMAN ALREADY EXISTS FOR THIS BARANGAY
    if ($role === 'chairman') {
        $check_chairman = "SELECT COUNT(*) FROM users WHERE role = 'chairman' AND barangay = ?";
        $check_stmt = $db->prepare($check_chairman);
        $check_stmt->execute([$barangay]);
        $chairman_exists = $check_stmt->fetchColumn();
        
        if ($chairman_exists > 0) {
            header("Location: users.php?error=SK Chairman already exists for $barangay. Each barangay can have only one SK Chairman.");
            exit();
        }
    }
    
    try {
        $query = "INSERT INTO users (username, password, role, barangay) VALUES (?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$username, $password, $role, $barangay]);
        
        header("Location: users.php?success=User added successfully");
        exit();
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            header("Location: users.php?error=Username already exists. Please choose a different username.");
        } else {
            header("Location: users.php?error=Error adding user: " . $e->getMessage());
        }
        exit();
    }
}

// Delete user
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];

    try {
        // Check for related budgets that reference this user to avoid FK constraint errors
        $check_budgets = "SELECT COUNT(*) FROM budgets WHERE user_id = ?";
        $check_stmt = $db->prepare($check_budgets);
        $check_stmt->execute([$user_id]);
        $related_count = (int)$check_stmt->fetchColumn();

        if ($related_count > 0) {
            // There are budgets referencing this user - do not delete and inform the admin
            header("Location: users.php?error=" . urlencode("Cannot delete user: there are $related_count budget(s) assigned to this user. Reassign or delete those budgets first."));
            exit();
        }

        // Safe to delete (and don't allow deleting admin via the WHERE clause)
        $query = "DELETE FROM users WHERE id = ? AND role != 'admin'";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);

        header("Location: users.php?success=User deleted successfully");
        exit();
    } catch (PDOException $e) {
        // Handle unexpected DB errors gracefully
        header("Location: users.php?error=" . urlencode("Error deleting user: " . $e->getMessage()));
        exit();
    }
}

// Get filtered users
$query = "SELECT u.*, b.cluster FROM users u 
          LEFT JOIN barangays b ON u.barangay = b.name 
          WHERE $where_clause
          ORDER BY b.cluster, u.barangay, u.role";
$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user statistics
$stats_query = "SELECT 
    COUNT(*) as total_users,
    COUNT(CASE WHEN role = 'chairman' THEN 1 END) as total_chairmen,
    COUNT(CASE WHEN role = 'treasurer' THEN 1 END) as total_treasurers,
    COUNT(CASE WHEN role = 'secretary' THEN 1 END) as total_secretaries,
    COUNT(DISTINCT barangay) as barangays_covered
    FROM users WHERE role != 'admin'";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - SK System</title>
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
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: #6c757d;
            background: #f8f9fa;
            padding: 15px 12px;
        }
        
        .table td {
            padding: 15px 12px;
            vertical-align: middle;
        }
        
        .badge-role {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        
        .btn-custom {
            border-radius: 10px;
            font-weight: 500;
            padding: 10px 20px;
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
        
        .btn-action {
            padding: 8px 12px;
            border-radius: 8px;
            margin: 2px;
            transition: all 0.3s ease;
        }
        
        .btn-action:hover {
            transform: translateY(-1px);
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        
        .cluster-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
        }
        
        .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .modal-header {
            border-bottom: 1px solid #e9ecef;
            padding: 20px 25px;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .modal-footer {
            border-top: 1px solid #e9ecef;
            padding: 20px 25px;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .role-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            margin-right: 10px;
        }
        
        .form-control::placeholder {
            color: #adb5bd;
        }
        
        .barangay-taken {
            color: #dc3545;
            font-style: italic;
        }
        
        .filter-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }
        
        .active-filters {
            background: #e7f1ff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .filter-badge {
            font-size: 0.8rem;
            padding: 6px 12px;
            margin: 2px;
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
                    <a class="nav-link active" href="users.php">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </a>
                    <a class="nav-link" href="assign_budget.php">
                        <i class="fas fa-money-bill-wave me-2"></i>Assign Budget
                    </a>
                    <a class="nav-link" href="view_chairmen.php">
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
                <!-- Header Section -->
                <div class="section-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-3">
                                <i class="fas fa-users me-3"></i>Manage SK Officials
                            </h2>
                            <p class="mb-0">Add and manage SK Chairmen, Treasurers, and Secretaries</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-light btn-custom" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                <i class="fas fa-user-plus me-2"></i>Add New Official
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_GET['success']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $_GET['error']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- User Statistics -->
                <div class="row mb-4">
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-primary text-white mx-auto mb-3">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h4 class="mb-1"><?php echo $stats['total_users']; ?></h4>
                                <p class="text-muted mb-0">Total Officials</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-success text-white mx-auto mb-3">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <h4 class="mb-1"><?php echo $stats['total_chairmen']; ?></h4>
                                <p class="text-muted mb-0">Chairmen</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-warning text-white mx-auto mb-3">
                                    <i class="fas fa-coins"></i>
                                </div>
                                <h4 class="mb-1"><?php echo $stats['total_treasurers']; ?></h4>
                                <p class="text-muted mb-0">Treasurers</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-info text-white mx-auto mb-3">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <h4 class="mb-1"><?php echo $stats['total_secretaries']; ?></h4>
                                <p class="text-muted mb-0">Secretaries</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-secondary text-white mx-auto mb-3">
                                    <i class="fas fa-building"></i>
                                </div>
                                <h4 class="mb-1"><?php echo $stats['barangays_covered']; ?></h4>
                                <p class="text-muted mb-0">Barangays</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 mb-3">
                        <div class="card stat-card border-0">
                            <div class="card-body text-center">
                                <div class="stat-icon bg-danger text-white mx-auto mb-3">
                                    <i class="fas fa-filter"></i>
                                </div>
                                <h4 class="mb-1"><?php echo count($users); ?></h4>
                                <p class="text-muted mb-0">Filtered</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" id="filterForm">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Filter by Barangay</label>
                                <select name="barangay" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Barangays</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay['name']); ?>" 
                                            <?php echo ($selected_barangay == $barangay['name']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($barangay['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Filter by Role</label>
                                <select name="role" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Roles</option>
                                    <option value="chairman" <?php echo ($selected_role == 'chairman') ? 'selected' : ''; ?>>SK Chairman</option>
                                    <option value="treasurer" <?php echo ($selected_role == 'treasurer') ? 'selected' : ''; ?>>Treasurer</option>
                                    <option value="secretary" <?php echo ($selected_role == 'secretary') ? 'selected' : ''; ?>>Secretary</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Search</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" placeholder="Search by username or barangay..." 
                                           value="<?php echo htmlspecialchars($search_query); ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <a href="users.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>

                    <!-- Active Filters Display -->
                    <?php if ($selected_barangay || $selected_role || $search_query): ?>
                    <div class="active-filters mt-3">
                        <h6 class="mb-2">Active Filters:</h6>
                        <div class="d-flex flex-wrap">
                            <?php if ($selected_barangay): ?>
                                <span class="badge bg-primary filter-badge">
                                    Barangay: <?php echo htmlspecialchars($selected_barangay); ?>
                                    <a href="<?php echo removeFilter('barangay'); ?>" class="text-white ms-2">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            <?php if ($selected_role): ?>
                                <span class="badge bg-success filter-badge">
                                    Role: <?php echo ucfirst($selected_role); ?>
                                    <a href="<?php echo removeFilter('role'); ?>" class="text-white ms-2">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            <?php if ($search_query): ?>
                                <span class="badge bg-info filter-badge">
                                    Search: "<?php echo htmlspecialchars($search_query); ?>"
                                    <a href="<?php echo removeFilter('search'); ?>" class="text-white ms-2">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Users Table -->
                <div class="card">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-list-alt me-2"></i>SK Officials List
                                <?php if ($selected_barangay || $selected_role || $search_query): ?>
                                    <small class="text-muted">(Filtered Results)</small>
                                <?php endif; ?>
                            </h4>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-primary fs-6 me-3">
                                    <?php echo count($users); ?> Officials
                                </span>
                                <?php if (count($users) > 0): ?>
                                    <button class="btn btn-outline-success btn-sm" onclick="exportToExcel()">
                                        <i class="fas fa-download me-2"></i>Export
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="usersTable">
                                <thead>
                                    <tr>
                                        <th>Official</th>
                                        <th>Role</th>
                                        <th>Barangay</th>
                                        <th>Cluster</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar bg-primary text-white">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div class="ms-3">
                                                    <strong class="d-block"><?php echo htmlspecialchars($user['username']); ?></strong>
                                                    <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $role_config = [
                                                'chairman' => ['class' => 'bg-success', 'icon' => 'user-tie'],
                                                'treasurer' => ['class' => 'bg-warning', 'icon' => 'coins'],
                                                'secretary' => ['class' => 'bg-info', 'icon' => 'clipboard-list']
                                            ];
                                            $role = $user['role'];
                                            ?>
                                            <div class="d-flex align-items-center">
                                                <div class="role-icon bg-white text-dark">
                                                    <i class="fas fa-<?php echo $role_config[$role]['icon']; ?>"></i>
                                                </div>
                                                <span class="badge badge-role <?php echo $role_config[$role]['class']; ?>">
                                                    <?php echo ucfirst($role); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['barangay'] ?? 'N/A'); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($user['cluster']): ?>
                                                <span class="badge cluster-badge bg-secondary">
                                                    <?php echo $user['cluster']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>Active
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="btn btn-outline-primary btn-action btn-sm" 
                                                        onclick="editUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $user['id']; ?><?php echo buildFilterParams(); ?>" 
                                                   class="btn btn-outline-danger btn-action btn-sm" 
                                                   onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($user['username']); ?>?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (count($users) === 0): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No SK Officials Found</h5>
                                            <p class="text-muted">
                                                <?php if ($selected_barangay || $selected_role || $search_query): ?>
                                                    No users match your current filters. 
                                                    <a href="users.php" class="text-primary">Clear filters</a> to see all users.
                                                <?php else: ?>
                                                    Start by adding new SK officials to the system.
                                                <?php endif; ?>
                                            </p>
                                            <?php if (!$selected_barangay && !$selected_role && !$search_query): ?>
                                                <button class="btn btn-custom-primary btn-custom" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                                    <i class="fas fa-user-plus me-2"></i>Add First Official
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Add New SK Official
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Username</label>
                                <input type="text" name="username" class="form-control" placeholder="Enter username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Role</label>
                                <select name="role" class="form-select" required onchange="updateBarangayOptions(this.value)">
                                    <option value="">Select Role</option>
                                    <option value="chairman">SK Chairman</option>
                                    <option value="treasurer">Treasurer</option>
                                    <option value="secretary">Secretary</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Barangay</label>
                                <select name="barangay" class="form-select" id="barangaySelect" required>
                                    <option value="">Select Barangay</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay['name']); ?>">
                                            <?php echo htmlspecialchars($barangay['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> Each barangay can have only one SK Chairman. Treasurers and Secretaries can be assigned to any barangay.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_user" class="btn btn-custom-primary btn-custom">
                            <i class="fas fa-save me-2"></i>Add Official
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Get all barangays initially
        const allBarangays = <?php echo json_encode(array_column($barangays, 'name')); ?>;
        let takenBarangays = [];

        // Fetch barangays that already have SK Chairmen
        function fetchTakenBarangays() {
            fetch('get_taken_barangays.php')
                .then(response => response.json())
                .then(data => {
                    takenBarangays = data;
                    updateBarangayOptions(document.querySelector('select[name="role"]').value);
                })
                .catch(error => console.error('Error:', error));
        }

        function updateBarangayOptions(role) {
            const barangaySelect = document.getElementById('barangaySelect');
            const currentValue = barangaySelect.value;
            
            // Clear existing options
            barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            
            // Filter barangays based on role
            allBarangays.forEach(barangay => {
                const option = document.createElement('option');
                option.value = barangay;
                option.textContent = barangay;
                
                // For SK Chairman, disable barangays that already have one
                if (role === 'chairman' && takenBarangays.includes(barangay)) {
                    option.disabled = true;
                    option.textContent += ' (Already has SK Chairman)';
                    option.classList.add('barangay-taken');
                }
                
                barangaySelect.appendChild(option);
            });
            
            // Restore previous selection if still valid
            if (currentValue && barangaySelect.querySelector(`option[value="${currentValue}"]:not([disabled])`)) {
                barangaySelect.value = currentValue;
            }
        }

        // Export to Excel functionality
        function exportToExcel() {
            const table = document.getElementById('usersTable');
            const html = table.outerHTML;
            const url = 'data:application/vnd.ms-excel;charset=utf-8,' + encodeURIComponent(html);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'SK_Officials_' + new Date().toLocaleDateString() + '.xls';
            link.click();
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            fetchTakenBarangays();
            
            // Update when role changes
            document.querySelector('select[name="role"]').addEventListener('change', function() {
                updateBarangayOptions(this.value);
            });
        });

        function editUser(userId) {
            alert('Edit user functionality for ID: ' + userId + ' would be implemented here.');
        }

        // Clear form when modal is closed
        document.getElementById('addUserModal').addEventListener('hidden.bs.modal', function () {
            document.querySelector('form').reset();
            fetchTakenBarangays(); // Refresh taken barangays
        });
    </script>
</body>
</html>

<?php
// Helper function to remove specific filter
function removeFilter($filter_name) {
    $params = $_GET;
    unset($params[$filter_name]);
    return 'users.php?' . http_build_query($params);
}

// Helper function to build filter parameters for delete links
function buildFilterParams() {
    $params = $_GET;
    unset($params['delete']);
    unset($params['success']);
    unset($params['error']);
    return $params ? '&' . http_build_query($params) : '';
}
?>