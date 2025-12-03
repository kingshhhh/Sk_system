<?php
// This file is included in other pages for consistent sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? '';

// Define color themes for each role
$color_themes = [
    'admin' => [
        'from' => '#667eea', 
        'to' => '#764ba2',
        'icon' => 'user-shield',
        'name' => 'Admin',
        'badge' => 'bg-purple'
    ],
    'chairman' => [
        'from' => '#28a745', 
        'to' => '#20c997',
        'icon' => 'user-tie',
        'name' => 'Barangay Chairman',
        'badge' => 'bg-success'
    ],
    'treasurer' => [
        'from' => '#ffc107', 
        'to' => '#fd7e14',
        'icon' => 'chart-pie',
        'name' => 'Treasurer',
        'badge' => 'bg-warning'
    ],
    'secretary' => [
        'from' => '#17a2b8', 
        'to' => '#6f42c1',
        'icon' => 'tasks',
        'name' => 'Secretary',
        'badge' => 'bg-info'
    ]
];

// Get theme for current role
$theme = $color_themes[$user_role] ?? $color_themes['chairman'];

// Special display for specific pages
$display_name = $theme['name'];
if ($current_page == 'tres_view_budget.php') {
    $display_name = 'Treasurer';
} elseif ($current_page == 'chairman_view_budget.php') {
    $display_name = 'Barangay Chairman';
} elseif ($current_page == 'chairman_update_status.php') {
    $display_name = 'Chairman';
} elseif ($current_page == 'sec_update_status.php') {
    $display_name = 'Secretary';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .sidebar {
            background: linear-gradient(135deg, <?php echo $theme['from']; ?> 0%, <?php echo $theme['to']; ?> 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
            overflow-y: auto;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            min-height: 100vh;
            padding: 30px;
            background: #f8f9fa;
        }
        
        .sidebar-header {
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .role-badge {
            font-size: 0.75rem;
            padding: 4px 12px;
            border-radius: 15px;
            background: rgba(255,255,255,0.15);
            display: inline-block;
            margin-top: 5px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .username-display {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.8);
            margin-top: 5px;
        }
        
        .current-time {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.6);
            text-align: center;
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: auto;
        }
        
        .logout-section {
            margin-top: auto;
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .logout-link {
            color: #ffc107 !important;
            font-weight: 500;
        }
        
        .logout-link:hover {
            color: #ffd700 !important;
            background: rgba(255,255,255,0.1) !important;
        }
        
        .sidebar-content {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        
        .sidebar-nav {
            flex-grow: 1;
            padding: 15px 0;
        }
        
        .icon-large {
            font-size: 2.5rem;
            margin-bottom: 15px;
            background: rgba(255,255,255,0.1);
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }
        
        .system-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .role-title {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        
        /* Animation for active link */
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(255,255,255,0.3); }
            70% { box-shadow: 0 0 0 5px rgba(255,255,255,0); }
            100% { box-shadow: 0 0 0 0 rgba(255,255,255,0); }
        }
        
        .sidebar .nav-link.active {
            animation: pulse 2s infinite;
            background: rgba(255,255,255,0.25);
        }
    </style>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-content">
            <div class="sidebar-header">
                <div class="icon-large">
                    <i class="fas fa-<?php echo $theme['icon']; ?>"></i>
                </div>
                <div class="system-title">SK System</div>
                <div class="role-title"><?php echo $display_name; ?></div>
                
                <?php if (isset($_SESSION['barangay']) && $_SESSION['barangay']): ?>
                    <div class="role-badge">
                        <i class="fas fa-map-marker-alt me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['barangay']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['username'])): ?>
                    <div class="username-display">
                        <i class="fas fa-user me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <nav class="sidebar-nav">
                <!-- Dashboard Link (for all roles) -->
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                
                <!-- Chairman Specific Links -->
                <?php if ($user_role == 'chairman'): ?>
                    <a class="nav-link <?php echo $current_page == 'create_project.php' ? 'active' : ''; ?>" href="create_project.php">
                        <i class="fas fa-plus-circle"></i> Create Project
                    </a>
                    
                    <a class="nav-link <?php echo $current_page == 'my_projects.php' ? 'active' : ''; ?>" href="my_projects.php">
                        <i class="fas fa-project-diagram"></i> My Projects
                    </a>
                    
                    <a class="nav-link <?php echo $current_page == 'chairman_view_budget.php' ? 'active' : ''; ?>" href="chairman_view_budget.php">
                        <i class="fas fa-chart-pie"></i> View Budget
                    </a>
                    
                    <a class="nav-link <?php echo $current_page == 'update_status.php' ? 'active' : ''; ?>" href="update_status.php">
                        <i class="fas fa-edit"></i> Update Status
                    </a>
                <?php endif; ?>
                
                <!-- Treasurer Specific Links -->
                <?php if ($user_role == 'treasurer'): ?>
                    <a class="nav-link <?php echo $current_page == 'tres_view_budget.php' ? 'active' : ''; ?>" href="tres_view_budget.php">
                        <i class="fas fa-chart-pie"></i> View Budget
                    </a>
                <?php endif; ?>
                
                <!-- Secretary Specific Links -->
                <?php if ($user_role == 'secretary'): ?>
                    <a class="nav-link <?php echo $current_page == 'sec_update_status.php' ? 'active' : ''; ?>" href="sec_update_status.php">
                        <i class="fas fa-camera"></i> Update Progress
                    </a>
                    
                    <a class="nav-link" href="../public_view/project_gallery.php" target="_blank">
                        <i class="fas fa-images"></i> Photo Gallery
                    </a>
                <?php endif; ?>
                
                <!-- Admin Specific Links -->
                <?php if ($user_role == 'admin'): ?>
                    <a class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>" href="users.php">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                    
                    <a class="nav-link <?php echo $current_page == 'assign_budget.php' ? 'active' : ''; ?>" href="assign_budget.php">
                        <i class="fas fa-money-bill-wave"></i> Assign Budget
                    </a>
                    
                    <a class="nav-link <?php echo $current_page == 'view_chairmen.php' ? 'active' : ''; ?>" href="view_chairmen.php">
                        <i class="fas fa-user-tie"></i> View SK Chairmen
                    </a>
                    
                    <a class="nav-link <?php echo $current_page == 'projects.php' ? 'active' : ''; ?>" href="projects.php">
                        <i class="fas fa-project-diagram"></i> All Projects
                    </a>
                <?php endif; ?>
                
                <!-- Public View Link (for all roles) -->
                <a class="nav-link" href="../public_view/projects.php" target="_blank">
                    <i class="fas fa-eye"></i> Public View
                </a>
            </nav>
            
            <div class="logout-section">
                <a class="nav-link logout-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
            
            <div class="current-time">
                <i class="fas fa-clock me-1"></i>
                <span id="current-time"><?php echo date('h:i A'); ?></span>
                <br>
                <small><?php echo date('F j, Y'); ?></small>
            </div>
        </div>
    </div>

    <script>
        // Update current time every minute
        function updateCurrentTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: true 
            });
            document.getElementById('current-time').textContent = timeString;
        }
        
        // Update time immediately and every minute
        updateCurrentTime();
        setInterval(updateCurrentTime, 60000);
        
        // Add hover effects
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active')) {
                    this.style.backgroundColor = 'rgba(255,255,255,0.15)';
                }
            });
            
            link.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active')) {
                    this.style.backgroundColor = '';
                }
            });
        });
    </script>
</body>
</html>