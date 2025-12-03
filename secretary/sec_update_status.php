<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['secretary']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get projects for the SK
$query = "SELECT p.*, u.username 
          FROM projects p 
          JOIN users u ON p.user_id = u.id 
          WHERE u.barangay = ? 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['barangay']]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update project status
if ($_POST && isset($_POST['update_status'])) {
    $project_id = $_POST['project_id'];
    $status = $_POST['status'];
    $description = $_POST['description'];
    
    // Update project status
    $update_query = "UPDATE projects SET status = ? WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$status, $project_id]);
    
    // Add status log
    $log_query = "INSERT INTO project_status_logs (project_id, updated_by, status_date, description) 
                  VALUES (?, ?, CURDATE(), ?)";
    $log_stmt = $db->prepare($log_query);
    $log_stmt->execute([$project_id, $_SESSION['user_id'], $description]);
    
    header("Location: update_status.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Project Status - Secretary Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Secretary-specific styling */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card-header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }
        .badge {
            font-size: 0.8em;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 25px;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.3);
        }
        h2 {
            color: #2d3748;
            border-bottom: 3px solid #6a11cb;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .form-control {
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            padding: 10px 15px;
        }
        .form-control:focus {
            border-color: #6a11cb;
            box-shadow: 0 0 0 3px rgba(106, 17, 203, 0.1);
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-clipboard-check me-2"></i>Update Project Status</h2>
                <div class="role-badge">
                    <span class="badge bg-gradient-primary">Secretary Access</span>
                </div>
            </div>

            <?php if (count($projects) == 0): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No projects found for your barangay.
            </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($projects as $project): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><?php echo htmlspecialchars($project['name']); ?></h5>
                                <span class="badge <?php 
                                    switch($project['status']) {
                                        case 'pending': echo 'bg-warning'; break;
                                        case 'ongoing': echo 'bg-info'; break;
                                        case 'completed': echo 'bg-success'; break;
                                        default: echo 'bg-secondary';
                                    }
                                ?>">
                                    <i class="fas fa-circle me-1" style="font-size: 0.6em;"></i>
                                    <?php echo ucfirst($project['status']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        Created by: <?php echo htmlspecialchars($project['username']); ?>
                                    </small>
                                </div>
                                
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($project['description'])); ?></p>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <strong>Budget:</strong>
                                        <span class="text-primary fw-bold">
                                            ₱<?php echo number_format($project['allocated_budget'], 2); ?>
                                        </span>
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                    </small>
                                </div>
                                
                                <hr>
                                
                                <form method="POST" class="mt-3">
                                    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-sync-alt me-1"></i>Update Status
                                        </label>
                                        <select name="status" class="form-select" required>
                                            <option value="pending" <?php echo $project['status'] == 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                            <option value="ongoing" <?php echo $project['status'] == 'ongoing' ? 'selected' : ''; ?>>🚧 Ongoing</option>
                                            <option value="completed" <?php echo $project['status'] == 'completed' ? 'selected' : ''; ?>>✅ Completed</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-edit me-1"></i>Status Notes
                                        </label>
                                        <textarea name="description" class="form-control" rows="3" required 
                                                  placeholder="Enter details about the current status of this project..."></textarea>
                                        <small class="text-muted">This note will be recorded in the project history.</small>
                                    </div>
                                    <button type="submit" name="update_status" class="btn btn-primary w-100">
                                        <i class="fas fa-save me-2"></i>Save Status Update
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add animation when updating status
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
                btn.disabled = true;
            });
        });
    </script>
</body>
</html>