<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['chairman']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get user's projects
$query = "SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>My Projects - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .project-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid #28a745;
        }
        
        .project-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
        }
        
        .btn-custom {
            border-radius: 8px;
            font-weight: 500;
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
        
        .empty-state {
            padding: 60px 20px;
            text-align: center;
        }
        
        .photo-badge {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            color: white;
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 10px;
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
        
        .update-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
        }
        
        .update-btn:hover {
            background: linear-gradient(135deg, #218838 0%, #1e9e8a 100%);
            color: white;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">My Projects</h2>
                        <p class="text-muted mb-0">Manage your SK projects in <?php echo $_SESSION['barangay']; ?></p>
                    </div>
                    <a href="create_project.php" class="btn btn-custom-primary btn-custom">
                        <i class="fas fa-plus me-2"></i>Create Project
                    </a>
                </div>

                <!-- Projects Summary -->
                <?php if (count($projects) > 0): ?>
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 bg-primary text-white">
                            <div class="card-body text-center py-3">
                                <h4 class="mb-1"><?php echo count($projects); ?></h4>
                                <p class="mb-0 small">Total Projects</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 bg-success text-white">
                            <div class="card-body text-center py-3">
                                <h4 class="mb-1"><?php echo array_sum($project_photos); ?></h4>
                                <p class="mb-0 small">Progress Photos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 bg-warning text-white">
                            <div class="card-body text-center py-3">
                                <h4 class="mb-1">
                                    <?php 
                                    $ongoing_count = array_filter($projects, fn($p) => $p['status'] === 'ongoing');
                                    echo count($ongoing_count); 
                                    ?>
                                </h4>
                                <p class="mb-0 small">Ongoing Projects</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 bg-info text-white">
                            <div class="card-body text-center py-3">
                                <h4 class="mb-1">
                                    <?php 
                                    $completed_count = array_filter($projects, fn($p) => $p['status'] === 'completed');
                                    echo count($completed_count); 
                                    ?>
                                </h4>
                                <p class="mb-0 small">Completed Projects</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (count($projects) > 0): ?>
                    <div class="row">
                        <?php foreach ($projects as $project): ?>
                        <div class="col-lg-6 col-xl-4 mb-4">
                            <div class="card project-card border h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5 class="card-title text-primary mb-0"><?php echo htmlspecialchars($project['name']); ?></h5>
                                        <div class="d-flex align-items-center gap-1">
                                            <?php if ($project_photos[$project['id']] > 0): ?>
                                                <span class="photo-badge">
                                                    <i class="fas fa-camera me-1"></i>
                                                    <?php echo $project_photos[$project['id']]; ?>
                                                </span>
                                            <?php endif; ?>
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
                                    
                                    <!-- Action Buttons -->
                                    <div class="d-flex gap-2">
                                        <a href="update_status.php?project_id=<?php echo $project['id']; ?>" 
                                           class="btn update-btn btn-sm flex-fill">
                                            <i class="fas fa-edit me-1"></i>Update Status
                                        </a>
                                        <a href="../public_view/project_gallery.php?id=<?php echo $project['id']; ?>" 
                                           class="btn gallery-btn btn-sm flex-fill" target="_blank">
                                            <i class="fas fa-eye me-1"></i>
                                            <?php if ($project_photos[$project['id']] > 0): ?>
                                                View Gallery
                                            <?php else: ?>
                                                Preview
                                            <?php endif; ?>
                                        </a>
                                    </div>

                                    <!-- Quick Stats -->
                                    <div class="mt-3 pt-3 border-top">
                                        <div class="row text-center">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Status Updates</small>
                                                <?php
                                                $updates_query = "SELECT COUNT(*) as update_count FROM project_status_logs WHERE project_id = ?";
                                                $updates_stmt = $db->prepare($updates_query);
                                                $updates_stmt->execute([$project['id']]);
                                                $update_count = $updates_stmt->fetch(PDO::FETCH_ASSOC)['update_count'];
                                                ?>
                                                <strong class="text-primary"><?php echo $update_count; ?></strong>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Progress Photos</small>
                                                <strong class="text-info"><?php echo $project_photos[$project['id']]; ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0">
                        <div class="card-body empty-state">
                            <i class="fas fa-project-diagram fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted">No Projects Yet</h3>
                            <p class="text-muted mb-4">You haven't created any projects yet. Start by creating your first SK project.</p>
                            <a href="create_project.php" class="btn btn-custom-primary btn-custom btn-lg">
                                <i class="fas fa-plus me-2"></i>Create Your First Project
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>