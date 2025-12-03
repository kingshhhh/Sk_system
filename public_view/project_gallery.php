<?php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get project with images
$project_id = $_GET['id'] ?? 0;
$query = "SELECT p.*, u.username, u.barangay, b.cluster 
          FROM projects p 
          JOIN users u ON p.user_id = u.id 
          LEFT JOIN barangays b ON u.barangay = b.name 
          WHERE p.id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$project) {
    header("Location: projects.php?error=Project not found");
    exit();
}

// Get project images from status logs
$images_query = "SELECT psl.*, u.username 
                 FROM project_status_logs psl 
                 JOIN users u ON psl.updated_by = u.id 
                 WHERE psl.project_id = ? AND psl.image IS NOT NULL 
                 ORDER BY psl.created_at DESC";
$images_stmt = $db->prepare($images_query);
$images_stmt->execute([$project_id]);
$project_images = $images_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all status updates for timeline
$updates_query = "SELECT psl.*, u.username 
                  FROM project_status_logs psl 
                  JOIN users u ON psl.updated_by = u.id 
                  WHERE psl.project_id = ? 
                  ORDER BY psl.created_at DESC";
$updates_stmt = $db->prepare($updates_query);
$updates_stmt->execute([$project_id]);
$project_updates = $updates_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Gallery - <?php echo htmlspecialchars($project['name']); ?> - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .gallery-img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 10px;
            transition: transform 0.3s ease;
            cursor: pointer;
        }
        .gallery-img:hover {
            transform: scale(1.05);
        }
        .progress-stage {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            text-align: center;
        }
        .modal-img {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 10px;
        }
        .timeline-item {
            border-left: 3px solid #28a745;
            padding-left: 20px;
            margin-bottom: 25px;
            position: relative;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 0;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #28a745;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
        }
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .image-counter {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .carousel-item img {
            height: 500px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar for Public View -->
    <?php 
    session_start();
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
    ?>
    <div class="user-navbar" style="background: <?php echo $role_colors[$role]; ?>">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="text-white">
                            <i class="fas fa-user me-2"></i>
                            You are logged in as <?php echo $role_names[$role]; ?>
                        </span>
                        <div>
                            <a href="<?php echo $dashboard_links[$role]; ?>" class="btn btn-light btn-sm me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                            <a href="projects.php" class="btn btn-outline-light btn-sm">
                                <i class="fas fa-grid me-2"></i>All Projects
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Public Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="projects.php">
                <i class="fas fa-university me-2"></i>SK Projects
            </a>
            <div class="navbar-nav">
                <a class="nav-link" href="projects.php">
                    <i class="fas fa-grid me-1"></i>All Projects
                </a>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb bg-transparent p-0 mb-3">
                            <li class="breadcrumb-item"><a href="projects.php" class="text-white">All Projects</a></li>
                            <li class="breadcrumb-item active text-white">Project Gallery</li>
                        </ol>
                    </nav>
                    <h1 class="display-5 fw-bold mb-3"><?php echo htmlspecialchars($project['name']); ?></h1>
                    <p class="lead mb-0"><?php echo htmlspecialchars($project['description']); ?></p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="fas fa-images fa-5x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Project Summary -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center border-end">
                                <h3 class="text-primary mb-1"><?php echo count($project_images); ?></h3>
                                <p class="text-muted mb-0">Progress Photos</p>
                            </div>
                            <div class="col-md-3 text-center border-end">
                                <h3 class="text-success mb-1">₱<?php echo number_format($project['allocated_budget'], 0); ?></h3>
                                <p class="text-muted mb-0">Project Budget</p>
                            </div>
                            <div class="col-md-3 text-center border-end">
                                <h3 class="text-info mb-1"><?php echo count($project_updates); ?></h3>
                                <p class="text-muted mb-0">Status Updates</p>
                            </div>
                            <div class="col-md-3 text-center">
                                <?php
                                $status_badges = [
                                    'pending' => ['class' => 'bg-warning', 'icon' => 'clock', 'text' => 'Planning'],
                                    'ongoing' => ['class' => 'bg-primary', 'icon' => 'tools', 'text' => 'Implementation'],
                                    'completed' => ['class' => 'bg-success', 'icon' => 'check-circle', 'text' => 'Completed']
                                ];
                                $status = $project['status'];
                                ?>
                                <span class="badge <?php echo $status_badges[$status]['class']; ?> status-badge fs-6">
                                    <i class="fas fa-<?php echo $status_badges[$status]['icon']; ?> me-1"></i>
                                    <?php echo $status_badges[$status]['text']; ?>
                                </span>
                                <p class="text-muted mb-0 mt-1">Current Status</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Timeline -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h4 class="mb-0"><i class="fas fa-chart-line me-2"></i>Project Progress Timeline</h4>
                    </div>
                    <div class="card-body">
                        <!-- Progress Bar -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Project Completion</span>
                                <span>
                                    <?php
                                    $status_percent = [
                                        'pending' => 25,
                                        'ongoing' => 65, 
                                        'completed' => 100
                                    ];
                                    $current_status = $project['status'];
                                    echo $status_percent[$current_status]; 
                                    ?>%
                                </span>
                            </div>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-success" 
                                     style="width: <?php echo $status_percent[$current_status]; ?>%">
                                    <?php echo $status_percent[$current_status]; ?>% Complete
                                </div>
                            </div>
                        </div>
                        
                        <!-- Progress Stages -->
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="progress-stage <?php echo $current_status == 'pending' ? 'bg-light border' : ($current_status == 'ongoing' || $current_status == 'completed' ? 'bg-success text-white' : 'bg-light'); ?>">
                                    <i class="fas fa-clipboard-list fa-2x mb-2"></i>
                                    <h6>Planning Phase</h6>
                                    <small>Project preparation and planning</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="progress-stage <?php echo $current_status == 'ongoing' ? 'bg-light border' : ($current_status == 'completed' ? 'bg-success text-white' : 'bg-light'); ?>">
                                    <i class="fas fa-tools fa-2x mb-2"></i>
                                    <h6>Implementation</h6>
                                    <small>Construction and execution</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="progress-stage <?php echo $current_status == 'completed' ? 'bg-success text-white' : 'bg-light'; ?>">
                                    <i class="fas fa-flag-checkered fa-2x mb-2"></i>
                                    <h6>Completed</h6>
                                    <small>Project finished</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Project Gallery -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-images me-2"></i>Project Gallery</h4>
                        <span class="badge bg-primary fs-6">
                            <i class="fas fa-camera me-1"></i>
                            <?php echo count($project_images); ?> Photos
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if (count($project_images) > 0): ?>
                            <!-- Image Carousel for Featured Photos -->
                            <?php if (count($project_images) > 1): ?>
                            <div class="mb-5">
                                <div id="projectCarousel" class="carousel slide" data-bs-ride="carousel">
                                    <div class="carousel-indicators">
                                        <?php for($i = 0; $i < count($project_images); $i++): ?>
                                            <button type="button" data-bs-target="#projectCarousel" 
                                                    data-bs-slide-to="<?php echo $i; ?>" 
                                                    class="<?php echo $i === 0 ? 'active' : ''; ?>"></button>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="carousel-inner rounded">
                                        <?php foreach ($project_images as $index => $image): ?>
                                        <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                            <img src="../uploads/<?php echo htmlspecialchars($image['image']); ?>" 
                                                 class="d-block w-100" 
                                                 alt="Project Progress">
                                            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded p-3">
                                                <h5>Progress Update</h5>
                                                <p><?php echo htmlspecialchars($image['description']); ?></p>
                                                <small>
                                                    <?php echo date('F d, Y', strtotime($image['status_date'])); ?> 
                                                    • By <?php echo htmlspecialchars($image['username']); ?>
                                                </small>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#projectCarousel" data-bs-slide="prev">
                                        <span class="carousel-control-prev-icon"></span>
                                    </button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#projectCarousel" data-bs-slide="next">
                                        <span class="carousel-control-next-icon"></span>
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Photo Grid -->
                            <div class="row">
                                <?php foreach ($project_images as $index => $image): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="position-relative">
                                            <img src="../uploads/<?php echo htmlspecialchars($image['image']); ?>" 
                                                 class="gallery-img card-img-top" 
                                                 alt="Project Progress"
                                                 data-bs-toggle="modal" 
                                                 data-bs-target="#imageModal"
                                                 data-image="../uploads/<?php echo htmlspecialchars($image['image']); ?>"
                                                 data-description="<?php echo htmlspecialchars($image['description']); ?>"
                                                 data-date="<?php echo date('M d, Y', strtotime($image['status_date'])); ?>"
                                                 data-author="<?php echo htmlspecialchars($image['username']); ?>">
                                            <span class="image-counter">#<?php echo $index + 1; ?></span>
                                        </div>
                                        <div class="card-body">
                                            <p class="card-text"><?php echo htmlspecialchars($image['description']); ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('M d, Y', strtotime($image['status_date'])); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($image['username']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-camera fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Photos Available Yet</h5>
                                <p class="text-muted">Progress photos will be added here as the project advances.</p>
                                <a href="projects.php" class="btn btn-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Projects
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Project Timeline -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h4 class="mb-0"><i class="fas fa-history me-2"></i>Project Timeline</h4>
                    </div>
                    <div class="card-body">
                        <?php if (count($project_updates) > 0): ?>
                            <?php foreach ($project_updates as $update): ?>
                            <div class="timeline-item">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="mb-1 text-primary">
                                        <i class="fas fa-calendar-day me-2"></i>
                                        <?php echo date('F d, Y', strtotime($update['status_date'])); ?>
                                    </h6>
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($update['username']); ?>
                                    </small>
                                </div>
                                
                                <p class="mb-2"><?php echo htmlspecialchars($update['description']); ?></p>
                                
                                <?php if ($update['image']): ?>
                                    <div class="mt-2">
                                        <img src="../uploads/<?php echo htmlspecialchars($update['image']); ?>" 
                                             alt="Progress Photo" 
                                             class="rounded me-2" 
                                             style="width: 80px; height: 80px; object-fit: cover; cursor: pointer;"
                                             data-bs-toggle="modal" 
                                             data-bs-target="#imageModal"
                                             data-image="../uploads/<?php echo htmlspecialchars($update['image']); ?>"
                                             data-description="<?php echo htmlspecialchars($update['description']); ?>"
                                             data-date="<?php echo date('M d, Y', strtotime($update['status_date'])); ?>"
                                             data-author="<?php echo htmlspecialchars($update['username']); ?>">
                                    </div>
                                <?php endif; ?>
                                
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    Posted: <?php echo date('h:i A', strtotime($update['created_at'])); ?>
                                </small>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No timeline updates available yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Project Progress Photo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" class="modal-img" alt="Project Progress">
                    <div class="mt-3 text-start">
                        <p id="modalDescription" class="mb-2 fs-5"></p>
                        <div class="d-flex justify-content-between text-muted">
                            <small id="modalDate"></small>
                            <small id="modalAuthor"></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>SK Projects Transparency Portal</h5>
                    <p class="mb-0">Promoting transparency and accountability in Sangguniang Kabataan projects.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0">
                        &copy; <?php echo date('Y'); ?> SK Federation. All rights reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            var imageModal = document.getElementById('imageModal');
            imageModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var imageSrc = button.getAttribute('data-image');
                var description = button.getAttribute('data-description');
                var date = button.getAttribute('data-date');
                var author = button.getAttribute('data-author');
                
                document.getElementById('modalImage').src = imageSrc;
                document.getElementById('modalDescription').textContent = description;
                document.getElementById('modalDate').textContent = 'Date: ' + date;
                document.getElementById('modalAuthor').textContent = 'By: ' + author;
            });
        });

        // Auto-advance carousel
        var carousel = new bootstrap.Carousel(document.getElementById('projectCarousel'), {
            interval: 5000,
            wrap: true
        });
    </script>
</body>
</html>