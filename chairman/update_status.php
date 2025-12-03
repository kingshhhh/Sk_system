<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

redirectBasedOnRole(['chairman']);

$database = new Database();
$db = $database->getConnection();

$project_id = $_GET['project_id'] ?? 0;

// Verify project belongs to chairman
$query = "SELECT * FROM projects WHERE id = ? AND user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$project_id, $_SESSION['user_id']]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$project){ 
    header("Location: my_projects.php?error=Project not found");
    exit();
}

// Handle status update
if($_POST && isset($_POST['update_status'])){
    $status = $_POST['status'];
    $description = $_POST['description'] ?? '';
    $uploaded_images = [];

    // Handle multiple image uploads
    if(isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $target_dir = "../uploads/";
        
        // Check if uploads directory exists, create if not
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Process each uploaded file
        foreach($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            if($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $image_name = time() . "_" . $key . "_" . basename($_FILES['images']['name'][$key]);
                $target_file = $target_dir . $image_name;
                
                if(move_uploaded_file($tmp_name, $target_file)) {
                    $uploaded_images[] = $image_name;
                }
            }
        }
    }

    try {
        // Update project status
        $update_query = "UPDATE projects SET status = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$status, $project_id]);

        // Add to status logs for each image
        foreach($uploaded_images as $image_name) {
            $log_query = "INSERT INTO project_status_logs (project_id, updated_by, status_date, description, image) 
                         VALUES (?, ?, CURDATE(), ?, ?)";
            $log_stmt = $db->prepare($log_query);
            $log_stmt->execute([$project_id, $_SESSION['user_id'], $description, $image_name]);
        }

        // If no images but description exists, still create a log entry
        if(empty($uploaded_images) && !empty($description)) {
            $log_query = "INSERT INTO project_status_logs (project_id, updated_by, status_date, description, image) 
                         VALUES (?, ?, CURDATE(), ?, NULL)";
            $log_stmt = $db->prepare($log_query);
            $log_stmt->execute([$project_id, $_SESSION['user_id'], $description]);
        }

        header("Location: update_status.php?project_id=" . $project_id . "&success=Status updated successfully");
        exit();
    } catch (PDOException $e) {
        $error = "Error updating status: " . $e->getMessage();
    }
}

// Get status logs
$logs_query = "
    SELECT psl.*, u.username 
    FROM project_status_logs psl 
    JOIN users u ON psl.updated_by = u.id 
    WHERE psl.project_id = ? 
    ORDER BY psl.created_at DESC
";
$logs_stmt = $db->prepare($logs_query);
$logs_stmt->execute([$project_id]);
$logs = $logs_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Project Status - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .status-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        
        .status-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
        
        .log-item {
            border-left: 4px solid #28a745;
            padding-left: 15px;
            margin-bottom: 20px;
        }
        
        .image-preview {
            max-width: 200px;
            border-radius: 8px;
            margin: 5px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .image-preview:hover {
            transform: scale(1.05);
        }
        
        .image-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        
        .preview-container {
            position: relative;
            display: inline-block;
        }
        
        .preview-container .btn-close {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(255,255,255,0.8);
            border-radius: 50%;
        }
        
        #imagePreview {
            min-height: 100px;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-edit me-2"></i>Update Project Status
                        </h2>
                        <p class="text-muted mb-0">Update progress for: <strong><?php echo htmlspecialchars($project['name']); ?></strong></p>
                    </div>
                    <div>
                        <a href="../public_view/project_gallery.php?id=<?php echo $project_id; ?>" 
                           class="btn btn-info btn-custom me-2" target="_blank">
                            <i class="fas fa-eye me-2"></i>View Public Gallery
                        </a>
                        <a href="my_projects.php" class="btn btn-outline-secondary btn-custom">
                            <i class="fas fa-arrow-left me-2"></i>Back to Projects
                        </a>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_GET['success']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Update Status Form -->
                    <div class="col-lg-6 mb-4">
                        <div class="card status-card border">
                            <div class="card-header bg-white py-3">
                                <h4 class="mb-0">
                                    <i class="fas fa-sync-alt me-2"></i>Update Progress
                                </h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data" id="statusForm">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Current Status</label>
                                        <select class="form-select" name="status" required>
                                            <option value="pending" <?php echo $project['status'] == 'pending' ? 'selected' : ''; ?>>⏳ Planning Phase</option>
                                            <option value="ongoing" <?php echo $project['status'] == 'ongoing' ? 'selected' : ''; ?>>🚧 Implementation Phase</option>
                                            <option value="completed" <?php echo $project['status'] == 'completed' ? 'selected' : ''; ?>>✅ Completed Project</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Progress Description</label>
                                        <textarea class="form-control" name="description" rows="4" 
                                                  placeholder="Describe the current progress, achievements, challenges, or updates. This will be visible to the public..." required></textarea>
                                        <small class="text-muted">Tell the community about the latest developments</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Progress Photos</label>
                                        <input type="file" class="form-control" name="images[]" 
                                               id="imageInput" accept="image/*" multiple>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            You can select multiple photos (Max 10 photos, 5MB each). These will be visible in the public gallery.
                                        </small>
                                    </div>
                                    
                                    <!-- Image Preview -->
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Selected Photos Preview</label>
                                        <div id="imagePreview" class="bg-light rounded">
                                            <div class="text-center text-muted py-4" id="noImagesText">
                                                <i class="fas fa-images fa-2x mb-2"></i>
                                                <p class="mb-0">No photos selected</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="update_status" class="btn btn-custom-primary btn-custom w-100 py-2">
                                        <i class="fas fa-save me-2"></i>Update Status & Photos
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Project Information -->
                    <div class="col-lg-6 mb-4">
                        <div class="card status-card border">
                            <div class="card-header bg-white py-3">
                                <h4 class="mb-0">
                                    <i class="fas fa-info-circle me-2"></i>Project Details
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Project Name:</strong>
                                    <p class="mb-0"><?php echo htmlspecialchars($project['name']); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Description:</strong>
                                    <p class="mb-0"><?php echo htmlspecialchars($project['description']); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Budget:</strong>
                                    <p class="mb-0 text-success">₱<?php echo number_format($project['allocated_budget'], 0); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Current Status:</strong>
                                    <?php
                                    $status_badges = [
                                        'pending' => ['class' => 'bg-warning', 'icon' => 'clock', 'text' => 'Planning'],
                                        'ongoing' => ['class' => 'bg-primary', 'icon' => 'tools', 'text' => 'Implementation'],
                                        'completed' => ['class' => 'bg-success', 'icon' => 'check-circle', 'text' => 'Completed']
                                    ];
                                    $status = $project['status'];
                                    ?>
                                    <span class="badge <?php echo $status_badges[$status]['class']; ?> ms-2">
                                        <i class="fas fa-<?php echo $status_badges[$status]['icon']; ?> me-1"></i>
                                        <?php echo $status_badges[$status]['text']; ?>
                                    </span>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Created:</strong>
                                    <p class="mb-0"><?php echo date('F d, Y', strtotime($project['created_at'])); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Total Progress Photos:</strong>
                                    <p class="mb-0">
                                        <?php 
                                        $photo_count = 0;
                                        foreach($logs as $log) {
                                            if($log['image']) $photo_count++;
                                        }
                                        echo $photo_count; 
                                        ?> photos
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Tips -->
                        <div class="card status-card border mt-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-lightbulb me-2"></i>Photo Tips
                                </h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <i class="fas fa-camera text-success me-2"></i>
                                        <small>Take photos from different angles</small>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-users text-primary me-2"></i>
                                        <small>Include community members when possible</small>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-ruler-combined text-warning me-2"></i>
                                        <small>Show progress comparisons (before/after)</small>
                                    </li>
                                    <li>
                                        <i class="fas fa-sun text-info me-2"></i>
                                        <small>Use good lighting for clear photos</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status History -->
                <div class="row">
                    <div class="col-12">
                        <div class="card status-card border">
                            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">
                                    <i class="fas fa-history me-2"></i>Progress History
                                </h4>
                                <span class="badge bg-primary">
                                    <?php echo count($logs); ?> Updates
                                </span>
                            </div>
                            <div class="card-body">
                                <?php if (count($logs) > 0): ?>
                                    <?php foreach ($logs as $log): ?>
                                        <div class="log-item">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-1 text-primary">
                                                    <i class="fas fa-calendar me-2"></i>
                                                    <?php echo date('F d, Y', strtotime($log['status_date'])); ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($log['username']); ?>
                                                </small>
                                            </div>
                                            
                                            <p class="mb-2"><?php echo htmlspecialchars($log['description']); ?></p>
                                            
                                            <?php if ($log['image']): ?>
                                                <div class="image-grid">
                                                    <img src="../uploads/<?php echo htmlspecialchars($log['image']); ?>" 
                                                         alt="Progress Image" 
                                                         class="image-preview"
                                                         data-bs-toggle="modal" 
                                                         data-bs-target="#imageModal"
                                                         data-image="../uploads/<?php echo htmlspecialchars($log['image']); ?>"
                                                         data-description="<?php echo htmlspecialchars($log['description']); ?>"
                                                         data-date="<?php echo date('M d, Y', strtotime($log['status_date'])); ?>">
                                                </div>
                                            <?php endif; ?>
                                            
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                Updated: <?php echo date('h:i A', strtotime($log['created_at'])); ?>
                                            </small>
                                        </div>
                                        <hr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No progress updates yet. Start documenting your project journey!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Progress Photo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" class="img-fluid rounded" alt="Project Progress">
                    <div class="mt-3 text-start">
                        <p id="modalDescription" class="mb-1"></p>
                        <small id="modalDate" class="text-muted"></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview functionality
        document.getElementById('imageInput').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const noImagesText = document.getElementById('noImagesText');
            const files = e.target.files;
            
            // Clear previous preview
            preview.innerHTML = '';
            
            if (files.length > 0) {
                noImagesText.style.display = 'none';
                
                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        
                        reader.onload = function(e) {
                            const imgContainer = document.createElement('div');
                            imgContainer.className = 'preview-container';
                            
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.className = 'image-preview';
                            img.style.width = '100px';
                            img.style.height = '100px';
                            img.style.objectFit = 'cover';
                            
                            imgContainer.appendChild(img);
                            preview.appendChild(imgContainer);
                        }
                        
                        reader.readAsDataURL(file);
                    }
                }
            } else {
                noImagesText.style.display = 'block';
                preview.appendChild(noImagesText);
            }
        });

        // Image modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            var imageModal = document.getElementById('imageModal');
            imageModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var imageSrc = button.getAttribute('data-image');
                var description = button.getAttribute('data-description');
                var date = button.getAttribute('data-date');
                
                document.getElementById('modalImage').src = imageSrc;
                document.getElementById('modalDescription').textContent = description;
                document.getElementById('modalDate').textContent = 'Date: ' + date;
            });
        });

        // Form validation
        document.getElementById('statusForm').addEventListener('submit', function(e) {
            const files = document.getElementById('imageInput').files;
            if (files.length > 10) {
                e.preventDefault();
                alert('Maximum 10 photos allowed. Please select fewer images.');
                return false;
            }
            
            // Check file sizes
            for (let file of files) {
                if (file.size > 5 * 1024 * 1024) { // 5MB
                    e.preventDefault();
                    alert('File ' + file.name + ' is too large. Maximum size is 5MB.');
                    return false;
                }
            }
        });
    </script>
</body>
</html>