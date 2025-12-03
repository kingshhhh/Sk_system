<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['chairman']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get available budget
$budget_query = "SELECT * FROM budgets WHERE user_id = ?";
$budget_stmt = $db->prepare($budget_query);
$budget_stmt->execute([$_SESSION['user_id']]);
$budget = $budget_stmt->fetch(PDO::FETCH_ASSOC);

// Create project
if ($_POST && isset($_POST['create_project'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $allocated_budget = $_POST['allocated_budget'];
    
    // Check if budget is sufficient
    if ($allocated_budget <= ($budget['total_budget'] - $budget['used_budget'])) {
        $query = "INSERT INTO projects (user_id, name, description, allocated_budget) VALUES (?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id'], $name, $description, $allocated_budget]);
        
        // Update used budget
        $new_used_budget = $budget['used_budget'] + $allocated_budget;
        $update_query = "UPDATE budgets SET used_budget = ? WHERE user_id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$new_used_budget, $_SESSION['user_id']]);
        
        header("Location: my_projects.php");
        exit();
    } else {
        $error = "Insufficient budget! Available: ₱" . number_format($budget['total_budget'] - $budget['used_budget'], 2);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Project - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        
        .btn-custom {
            border-radius: 10px;
            font-weight: 500;
            padding: 12px 25px;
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
        
        .budget-info {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="main-content">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h2 class="mb-1">Create New Project</h2>
                                <p class="text-muted mb-0">Start a new SK project for <?php echo $_SESSION['barangay']; ?></p>
                            </div>
                            <a href="my_projects.php" class="btn btn-outline-secondary btn-custom">
                                <i class="fas fa-arrow-left me-2"></i>Back to Projects
                            </a>
                        </div>

                        <div class="card">
                            <div class="card-header bg-white py-4">
                                <h4 class="mb-0">
                                    <i class="fas fa-plus-circle me-2"></i>Project Details
                                </h4>
                            </div>
                            <div class="card-body">
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="budget-info mb-4">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h4 class="mb-2">₱<?php echo number_format($budget['total_budget'] - $budget['used_budget'], 2); ?></h4>
                                            <p class="mb-0">Available Budget for New Projects</p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <i class="fas fa-wallet fa-3x opacity-75"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-12 mb-4">
                                            <label class="form-label fw-bold">Project Name</label>
                                            <input type="text" name="name" class="form-control" placeholder="Enter project name" required>
                                        </div>
                                        
                                        <div class="col-md-12 mb-4">
                                            <label class="form-label fw-bold">Project Description</label>
                                            <textarea name="description" class="form-control" rows="5" placeholder="Describe your project details..." required></textarea>
                                        </div>
                                        
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">Allocated Budget</label>
                                            <input type="number" name="allocated_budget" step="0.01" class="form-control" 
                                                   placeholder="Enter budget amount" 
                                                   min="0.01" 
                                                   max="<?php echo $budget['total_budget'] - $budget['used_budget']; ?>" 
                                                   required>
                                            <div class="form-text">
                                                Maximum: ₱<?php echo number_format($budget['total_budget'] - $budget['used_budget'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex gap-3 mt-4">
                                        <button type="submit" name="create_project" class="btn btn-custom-primary btn-custom">
                                            <i class="fas fa-save me-2"></i>Create Project
                                        </button>
                                        <a href="my_projects.php" class="btn btn-outline-secondary btn-custom">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                    </div>
                                </form>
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