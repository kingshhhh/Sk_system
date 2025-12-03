<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['chairman']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get budget for the Chairman
$query = "SELECT b.*, u.barangay 
          FROM budgets b 
          JOIN users u ON b.user_id = u.id 
          WHERE u.id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$budget = $stmt->fetch(PDO::FETCH_ASSOC);

// Get Chairman's projects
$project_query = "SELECT p.* 
                 FROM projects p 
                 WHERE p.user_id = ? 
                 ORDER BY p.created_at DESC";
$project_stmt = $db->prepare($project_query);
$project_stmt->execute([$_SESSION['user_id']]);
$projects = $project_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Budget - Chairman Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .budget-card {
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }
        .budget-total {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .budget-used {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
        }
        .budget-remaining {
            background: linear-gradient(135deg, #007bff 0%, #6610f2 100%);
        }
        .budget-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        .progress {
            height: 12px;
            border-radius: 10px;
        }
        .table th {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
        }
        h2 {
            color: #2d3748;
            border-bottom: 3px solid #28a745;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .sidebar {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .main-content {
            margin-left: 16.666667%;
            width: 83.333333%;
            min-height: 100vh;
            padding: 30px;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-chart-pie me-2"></i>Budget Overview</h2>
                        <span class="badge bg-success fs-6 px-3 py-2">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <?php echo $_SESSION['barangay']; ?>
                        </span>
                    </div>

                    <?php if ($budget): ?>
                    <!-- Budget Summary Cards -->
                    <div class="row mb-5">
                        <div class="col-md-4 mb-4">
                            <div class="budget-card budget-total">
                                <div class="budget-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <h3 class="mb-2">₱<?php echo number_format($budget['total_budget'], 2); ?></h3>
                                <p class="mb-0">Total Budget Allocation</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="budget-card budget-used">
                                <div class="budget-icon">
                                    <i class="fas fa-receipt"></i>
                                </div>
                                <h3 class="mb-2">₱<?php echo number_format($budget['used_budget'], 2); ?></h3>
                                <p class="mb-0">Budget Utilized</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="budget-card budget-remaining">
                                <div class="budget-icon">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <h3 class="mb-2">₱<?php echo number_format($budget['total_budget'] - $budget['used_budget'], 2); ?></h3>
                                <p class="mb-0">Available Balance</p>
                            </div>
                        </div>
                    </div>

                    <!-- Budget Progress -->
                    <div class="row mb-5">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-line me-2"></i>Budget Utilization Progress
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    $used_percentage = $budget['total_budget'] > 0 ? ($budget['used_budget'] / $budget['total_budget']) * 100 : 0;
                                    $remaining_percentage = 100 - $used_percentage;
                                    ?>
                                    <div class="mb-4">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="fw-bold">Budget Usage</span>
                                            <span class="fw-bold"><?php echo number_format($used_percentage, 1); ?>%</span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" 
                                                 style="width: <?php echo $used_percentage; ?>%">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="p-3 border rounded bg-light">
                                                <h4 class="text-success mb-1"><?php echo number_format($used_percentage, 1); ?>%</h4>
                                                <small class="text-muted">Used (₱<?php echo number_format($budget['used_budget'], 2); ?>)</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 border rounded bg-light">
                                                <h4 class="text-primary mb-1"><?php echo number_format($remaining_percentage, 1); ?>%</h4>
                                                <small class="text-muted">Available (₱<?php echo number_format($budget['total_budget'] - $budget['used_budget'], 2); ?>)</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Projects Table -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-project-diagram me-2"></i>My Projects Budget Allocation
                            </h5>
                            <a href="my_projects.php" class="btn btn-success btn-sm">
                                <i class="fas fa-eye me-1"></i>View All Projects
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Project Name</th>
                                            <th>Status</th>
                                            <th>Allocated Budget</th>
                                            <th>Date Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($projects) > 0): ?>
                                            <?php foreach ($projects as $project): ?>
                                            <tr>
                                                <td class="fw-bold"><?php echo htmlspecialchars($project['name']); ?></td>
                                                <td>
                                                    <span class="badge <?php 
                                                        switch($project['status']) {
                                                            case 'pending': echo 'bg-warning'; break;
                                                            case 'ongoing': echo 'bg-info'; break;
                                                            case 'completed': echo 'bg-success'; break;
                                                        }
                                                    ?>">
                                                        <i class="fas fa-<?php 
                                                            switch($project['status']) {
                                                                case 'pending': echo 'clock'; break;
                                                                case 'ongoing': echo 'spinner'; break;
                                                                case 'completed': echo 'check-circle'; break;
                                                            }
                                                        ?> me-1"></i>
                                                        <?php echo ucfirst($project['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="fw-bold text-primary">
                                                    ₱<?php echo number_format($project['allocated_budget'], 2); ?>
                                                </td>
                                                <td><?php echo date('F d, Y', strtotime($project['created_at'])); ?></td>
                                                <td>
                                                    <a href="my_projects.php?edit=<?php echo $project['id']; ?>" 
                                                       class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                                                    <p class="text-muted">No projects created yet</p>
                                                    <a href="create_project.php" class="btn btn-success">
                                                        <i class="fas fa-plus-circle me-2"></i>Create Your First Project
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                    <?php if (count($projects) > 0): ?>
                                    <tfoot>
                                        <tr class="table-active">
                                            <td colspan="2" class="text-end fw-bold">Total Project Budget:</td>
                                            <td class="fw-bold text-success">
                                                ₱<?php 
                                                $total_project_budget = array_sum(array_column($projects, 'allocated_budget'));
                                                echo number_format($total_project_budget, 2); 
                                                ?>
                                            </td>
                                            <td colspan="2"></td>
                                        </tr>
                                    </tfoot>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-money-bill-wave fa-4x text-muted mb-4"></i>
                            <h3 class="mb-3">No Budget Assigned Yet</h3>
                            <p class="text-muted mb-4">Your SK budget has not been allocated yet.</p>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Please contact the SK Administrator to request budget allocation for your barangay.
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>