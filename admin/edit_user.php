<?php
require_once '../includes/auth.php';
redirectBasedOnRole(['admin']);
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get user ID from URL
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch user data
$query = "SELECT * FROM users WHERE id = ? AND role != 'admin'";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// If user doesn't exist, redirect back
if (!$user) {
    header("Location: users.php?error=User not found");
    exit();
}

// Get all barangays for dropdown
$barangays_query = "SELECT name FROM barangays ORDER BY name";
$barangays_stmt = $db->prepare($barangays_query);
$barangays_stmt->execute();
$barangays = $barangays_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $username = $_POST['username'];
    $role = $_POST['role'];
    $barangay = $_POST['barangay'];
    $status = $_POST['status'];
    
    // If password is provided, update it
    $password_update = "";
    $params = [$username, $role, $barangay, $status];
    
    if (!empty($_POST['password'])) {
        $password_update = ", password = ?";
        array_splice($params, 1, 0, md5($_POST['password']));
    }
    
    // CHECK IF SK CHAIRMAN ALREADY EXISTS FOR THIS BARANGAY (if changing to chairman)
    if ($role === 'chairman') {
        $check_chairman = "SELECT COUNT(*) FROM users WHERE role = 'chairman' AND barangay = ? AND id != ?";
        $check_stmt = $db->prepare($check_chairman);
        $check_stmt->execute([$barangay, $user_id]);
        $chairman_exists = $check_stmt->fetchColumn();
        
        if ($chairman_exists > 0) {
            header("Location: edit_user.php?id=$user_id&error=SK Chairman already exists for $barangay. Each barangay can have only one SK Chairman.");
            exit();
        }
    }
    
    try {
        if (!empty($_POST['password'])) {
            $query = "UPDATE users SET username = ?, password = ?, role = ?, barangay = ?, status = ? WHERE id = ?";
        } else {
            $query = "UPDATE users SET username = ?, role = ?, barangay = ?, status = ? WHERE id = ?";
        }
        
        $params[] = $user_id; // Add user_id at the end
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        header("Location: users.php?success=User updated successfully");
        exit();
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            header("Location: edit_user.php?id=$user_id&error=Username already exists. Please choose a different username.");
        } else {
            header("Location: edit_user.php?id=$user_id&error=Error updating user: " . $e->getMessage());
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - SK System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 25px;
        }
        
        .btn-custom {
            border-radius: 10px;
            font-weight: 500;
            padding: 10px 25px;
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
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .back-btn {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.3s ease;
        }
        
        .back-btn:hover {
            opacity: 0.9;
            color: white;
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin: 0 auto 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-2">
                                    <i class="fas fa-user-edit me-2"></i>Edit SK Official
                                </h3>
                                <p class="mb-0">Update user details and permissions</p>
                            </div>
                            <a href="users.php" class="back-btn">
                                <i class="fas fa-arrow-left"></i> Back to Users
                            </a>
                        </div>
                    </div>
                    
                    <div class="card-body p-5">
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($_GET['error']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="text-center mb-4">
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                            <p class="text-muted">User ID: <?php echo $user['id']; ?></p>
                        </div>
                        
                        <form method="POST" id="editUserForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Username</label>
                                    <input type="text" name="username" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Password (Leave blank to keep current)</label>
                                    <input type="password" name="password" class="form-control" 
                                           placeholder="Enter new password">
                                    <small class="text-muted">Only fill if you want to change the password</small>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Role</label>
                                    <select name="role" class="form-select" required id="roleSelect" onchange="updateBarangayOptions()">
                                        <option value="">Select Role</option>
                                        <option value="chairman" <?php echo $user['role'] == 'chairman' ? 'selected' : ''; ?>>SK Chairman</option>
                                        <option value="treasurer" <?php echo $user['role'] == 'treasurer' ? 'selected' : ''; ?>>Treasurer</option>
                                        <option value="secretary" <?php echo $user['role'] == 'secretary' ? 'selected' : ''; ?>>Secretary</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Status</label>
                                    <select name="status" class="form-select" required>
                                        <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Barangay</label>
                                <select name="barangay" class="form-select" id="barangaySelect" required>
                                    <option value="">Select Barangay</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay['name']); ?>"
                                            <?php echo ($user['barangay'] == $barangay['name']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($barangay['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="alert alert-info mt-4">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Important:</strong> Each barangay can have only one SK Chairman. If you change this user's role to Chairman, make sure the selected barangay doesn't already have a Chairman.
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <a href="users.php" class="btn btn-secondary btn-custom">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                                <button type="submit" name="update_user" class="btn btn-custom-primary btn-custom">
                                    <i class="fas fa-save me-2"></i>Update Official
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Get all barangays
        const allBarangays = <?php echo json_encode(array_column($barangays, 'name')); ?>;
        
        // Function to update barangay options based on role
        function updateBarangayOptions() {
            const role = document.getElementById('roleSelect').value;
            const barangaySelect = document.getElementById('barangaySelect');
            const currentValue = barangaySelect.value;
            
            // For SK Chairman role, fetch taken barangays
            if (role === 'chairman') {
                fetchTakenBarangays();
            }
        }
        
        // Fetch barangays that already have SK Chairmen
        function fetchTakenBarangays() {
            fetch('get_taken_barangays.php')
                .then(response => response.json())
                .then(data => {
                    const barangaySelect = document.getElementById('barangaySelect');
                    const currentValue = barangaySelect.value;
                    
                    // Clear and rebuild options
                    barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                    
                    allBarangays.forEach(barangay => {
                        const option = document.createElement('option');
                        option.value = barangay;
                        option.textContent = barangay;
                        
                        // Disable barangays that already have a chairman
                        if (data.includes(barangay) && barangay !== '<?php echo $user['barangay']; ?>') {
                            option.disabled = true;
                            option.textContent += ' (Already has SK Chairman)';
                            option.style.color = '#dc3545';
                        }
                        
                        barangaySelect.appendChild(option);
                    });
                    
                    // Restore current selection if still valid
                    if (currentValue && barangaySelect.querySelector(`option[value="${currentValue}"]:not([disabled])`)) {
                        barangaySelect.value = currentValue;
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // If current role is chairman, fetch taken barangays
            if (document.getElementById('roleSelect').value === 'chairman') {
                fetchTakenBarangays();
            }
        });
    </script>
</body>
</html>