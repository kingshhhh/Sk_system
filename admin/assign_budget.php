<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['admin']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all SK Chairmen
$query = "SELECT * FROM users WHERE role = 'chairman' ORDER BY barangay";
$stmt = $db->prepare($query);
$stmt->execute();
$chairmen = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Assign budget
if ($_POST && isset($_POST['assign_budget'])) {
    $user_id = $_POST['user_id'];
    $total_budget = $_POST['total_budget'];
    
    try {
        // Check if budget already exists
        $check_query = "SELECT * FROM budgets WHERE user_id = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$user_id]);
        
        if ($check_stmt->rowCount() > 0) {
            // Update existing budget
            $update_query = "UPDATE budgets SET total_budget = ? WHERE user_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$total_budget, $user_id]);
            $message = "success=Budget updated successfully";
        } else {
            // Insert new budget with used_budget default 0
            $insert_query = "INSERT INTO budgets (user_id, total_budget, used_budget) VALUES (?, ?, 0)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$user_id, $total_budget]);
            $message = "success=Budget assigned successfully";
        }
        
        header("Location: assign_budget.php?$message");
        exit();
        
    } catch (PDOException $e) {
        header("Location: assign_budget.php?error=Database error: " . $e->getMessage());
        exit();
    }
}

// Get budget assignments with proper join
$budget_query = "SELECT b.*, u.username, u.barangay 
                 FROM budgets b 
                 JOIN users u ON b.user_id = u.id 
                 ORDER BY u.barangay";
$budget_stmt = $db->prepare($budget_query);
$budget_stmt->execute();
$budgets = $budget_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Budget - SK System</title>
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
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
        }
        
        .budget-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-1px);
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
                    <a class="nav-link active" href="assign_budget.php">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-money-bill-wave me-2"></i>Assign Budget
                        </h2>
                        <p class="text-muted mb-0">Allocate budgets to SK units and monitor utilization</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignBudgetModal">
                        <i class="fas fa-plus me-2"></i>Assign New Budget
                    </button>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($_GET['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo htmlspecialchars($_GET['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Budget Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0">₱<?php 
                                            $total_allocated = array_sum(array_column($budgets, 'total_budget'));
                                            echo number_format($total_allocated, 0); 
                                        ?></h4>
                                        <p class="mb-0">Total Allocated</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-wallet fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0">₱<?php 
                                            $total_used = array_sum(array_column($budgets, 'used_budget'));
                                            echo number_format($total_used, 0); 
                                        ?></h4>
                                        <p class="mb-0">Total Used</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-chart-line fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0">₱<?php 
                                            $total_remaining = $total_allocated - $total_used;
                                            echo number_format($total_remaining, 0); 
                                        ?></h4>
                                        <p class="mb-0">Total Remaining</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-piggy-bank fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Budget Assignments Table -->
                <div class="card">
                    <div class="card-header bg-white border-0 py-3">
                        <h4 class="mb-0">
                            <i class="fas fa-list me-2"></i>Budget Assignments
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (count($budgets) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped budget-table">
                                    <thead>
                                        <tr>
                                            <th>SK Chairman</th>
                                            <th>Barangay</th>
                                            <th>Total Budget</th>
                                            <th>Used Budget</th>
                                            <th>Remaining</th>
                                            <th>Utilization</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($budgets as $budget): 
                                            $remaining = $budget['total_budget'] - $budget['used_budget'];
                                            $utilization = $budget['total_budget'] > 0 ? ($budget['used_budget'] / $budget['total_budget']) * 100 : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($budget['username']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($budget['barangay']); ?></td>
                                            <td class="text-success fw-bold">₱<?php echo number_format($budget['total_budget'], 0); ?></td>
                                            <td class="text-warning">₱<?php echo number_format($budget['used_budget'], 0); ?></td>
                                            <td class="text-primary fw-bold">₱<?php echo number_format($remaining, 0); ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                        <div class="progress-bar 
                                                            <?php echo $utilization > 80 ? 'bg-danger' : ($utilization > 50 ? 'bg-warning' : 'bg-success'); ?>" 
                                                            role="progressbar" 
                                                            style="width: <?php echo $utilization; ?>%">
                                                        </div>
                                                    </div>
                                                    <small class="text-muted"><?php echo number_format($utilization, 1); ?>%</small>
                                                </div>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="editBudget(
                                                            <?php echo $budget['user_id']; ?>,
                                                            '<?php echo addslashes($budget['username']); ?>',
                                                            <?php echo $budget['total_budget']; ?>
                                                        )">
                                                    <i class="fas fa-edit me-1"></i>Edit
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-money-bill-wave fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Budgets Assigned</h4>
                                <p class="text-muted">Start by assigning budgets to SK Chairmen using the button above.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Budget Modal -->
    <div class="modal fade" id="assignBudgetModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-money-bill-wave me-2"></i>Assign Budget
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select SK Chairman</label>
                            <select name="user_id" class="form-select" required>
                                <option value="">Select Chairman</option>
                                <?php foreach ($chairmen as $chairman): ?>
                                <option value="<?php echo $chairman['id']; ?>">
                                    <?php echo htmlspecialchars($chairman['username'] . ' - ' . $chairman['barangay']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Budget Amount</label>
                            <div class="input-group">
                                <span class="input-group-text">₱</span>
                                <input type="number" name="total_budget" step="1000" min="0" class="form-control" required 
                                       placeholder="200000">
                            </div>
                            <small class="form-text text-muted">Enter the total budget amount for this SK unit</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="assign_budget" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Assign Budget
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editBudget(userId, username, currentBudget) {
            // You can implement edit functionality here
            // For now, we'll pre-fill the modal with existing data
            document.querySelector('select[name="user_id"]').value = userId;
            document.querySelector('input[name="total_budget"]').value = currentBudget;
            
            // Open the modal
            const modal = new bootstrap.Modal(document.getElementById('assignBudgetModal'));
            modal.show();
            
            // Change modal title for editing
            document.querySelector('#assignBudgetModal .modal-title').innerHTML = 
                '<i class="fas fa-edit me-2"></i>Edit Budget for ' + username;
        }
    </script>
</body>
</html>