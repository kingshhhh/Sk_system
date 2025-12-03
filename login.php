<?php
session_start();
require_once "config/database.php";

if ($_POST && isset($_POST['username']) && isset($_POST['password']) && isset($_POST['role'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $selectedRole = trim($_POST['role']);
    
    // Query with role validation - check both username AND role
    $query = "SELECT id, username, password, role, barangay FROM users WHERE username = :username AND role = :role";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':role', $selectedRole);
    
    if ($stmt->execute()) {
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $hashed_password = $row['password'];
            
            // Verify password (MD5 based on your current data)
            if (md5($password) === $hashed_password) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['barangay'] = $row['barangay'];
                
                // Store the selected role for validation (optional)
                $_SESSION['selected_role'] = $selectedRole;
                
                header("Location: dashboard.php");
                exit();
            } else {
                $_SESSION['error'] = "Invalid password for the selected role.";
            }
        } else {
            $_SESSION['error'] = "No user found with this username for the selected role.";
        }
    } else {
        $_SESSION['error'] = "Database error.";
    }
    
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SK System - Login</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .login-header h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .login-header p {
            color: #718096;
            font-size: 16px;
            font-weight: 500;
        }

        .role-selection {
            text-align: center;
            margin-bottom: 30px;
        }

        .role-selection h2 {
            color: #4a5568;
            font-size: 18px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .role-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 25px;
        }

        .btn-role {
            padding: 16px 12px;
            background: #f7fafc;
            color: #4a5568;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .btn-role:hover {
            background: white;
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
        }

        .btn-role.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .role-icon {
            font-size: 20px;
        }

        .login-form {
            display: none;
        }

        .login-form.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f7fafc;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(102, 126, 234, 0.4);
        }

        .btn-public {
            width: 100%;
            padding: 16px;
            background: #48bb78;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(72, 187, 120, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-public:hover {
            background: #38a169;
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(72, 187, 120, 0.4);
        }

        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            text-align: center;
            border: 1px solid #feb2b2;
            font-weight: 500;
        }

        .back-button {
            width: 100%;
            padding: 14px;
            background: #a0aec0;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .back-button:hover {
            background: #718096;
            transform: translateY(-2px);
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f7fafc;
        }

        .form-header h1 {
            color: #2d3748;
            font-size: 24px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .form-header p {
            color: #718096;
            font-size: 15px;
            font-weight: 500;
        }

        .role-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 8px;
        }
        
        /* Password toggle styles */
        .password-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            font-size: 16px;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .role-hint {
            color: #718096;
            font-size: 14px;
            text-align: center;
            margin-top: 10px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Role Selection Section -->
        <div class="role-selection" id="roleSelection">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-users"></i>
                </div>
                <h1>SK System</h1>
                <p>Select your role to continue</p>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <h2>Choose Your Role</h2>
            <div class="role-buttons">
                <button type="button" class="btn-role" onclick="selectRole('admin')">
                    <i class="fas fa-crown role-icon"></i>
                    Admin
                </button>
                <button type="button" class="btn-role" onclick="selectRole('chairman')">
                    <i class="fas fa-user-tie role-icon"></i>
                    Chairman
                </button>
                <button type="button" class="btn-role" onclick="selectRole('treasurer')">
                    <i class="fas fa-coins role-icon"></i>
                    Treasurer
                </button>
                <button type="button" class="btn-role" onclick="selectRole('secretary')">
                    <i class="fas fa-clipboard-list role-icon"></i>
                    Secretary
                </button>
            </div>
            
            <button type="button" class="btn-public" onclick="window.location.href='public_view/projects.php'">
                <i class="fas fa-eye"></i>
                Public View
            </button>
        </div>

        <!-- Login Form Section (Hidden by default) -->
        <div class="login-form" id="loginForm">
            <div class="form-header">
                <h1 id="formTitle">SK System Login</h1>
                <p id="formSubtitle">Enter your credentials</p>
                <div class="role-badge" id="roleBadge">Admin</div>
                <div class="role-hint" id="roleHint">Only users with this role can login here</div>
            </div>

            <button type="button" class="back-button" onclick="goBackToRoles()">
                <i class="fas fa-arrow-left"></i>
                Back to Role Selection
            </button>

            <form method="POST" action="" id="loginFormElement" onsubmit="return validateForm()">
                <input type="hidden" id="selectedRole" name="role">
                
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input type="text" id="username" name="username" required autocomplete="username" placeholder="Enter your username">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                        <button type="button" class="toggle-password" onclick="togglePassword()">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="loginButton">
                    <i class="fas fa-sign-in-alt"></i> <span id="loginText">Login as Admin</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        let selectedRole = '';
        
        function selectRole(role) {
            selectedRole = role;
            
            // Set the selected role
            document.getElementById('selectedRole').value = role;
            
            // Update form titles based on role
            const roleTitles = {
                'admin': 'Admin Access',
                'chairman': 'Chairman Access', 
                'treasurer': 'Treasurer Access',
                'secretary': 'Secretary Access'
            };
            
            const roleSubtitles = {
                'admin': 'Enter your administrator credentials',
                'chairman': 'Enter your chairman credentials',
                'treasurer': 'Enter your treasurer credentials', 
                'secretary': 'Enter your secretary credentials'
            };

            const roleBadges = {
                'admin': 'Administrator',
                'chairman': 'Barangay Chairman',
                'treasurer': 'Treasurer',
                'secretary': 'Secretary'
            };
            
            const roleHints = {
                'admin': 'Only administrators can login here',
                'chairman': 'Only barangay chairmen can login here',
                'treasurer': 'Only treasurers can login here',
                'secretary': 'Only secretaries can login here'
            };
            
            document.getElementById('formTitle').textContent = roleTitles[role];
            document.getElementById('formSubtitle').textContent = roleSubtitles[role];
            document.getElementById('roleBadge').textContent = roleBadges[role];
            document.getElementById('roleHint').textContent = roleHints[role];
            document.getElementById('loginText').textContent = `Login as ${role.charAt(0).toUpperCase() + role.slice(1)}`;
            
            // Clear form fields
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            
            // Highlight selected role button
            document.querySelectorAll('.btn-role').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Show login form and hide role selection
            document.getElementById('roleSelection').style.display = 'none';
            document.getElementById('loginForm').classList.add('active');
            
            // Focus on username field
            setTimeout(() => {
                document.getElementById('username').focus();
            }, 300);
        }
        
        function goBackToRoles() {
            // Show role selection and hide login form
            document.getElementById('roleSelection').style.display = 'block';
            document.getElementById('loginForm').classList.remove('active');
            
            // Clear form
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            document.getElementById('selectedRole').value = '';
            selectedRole = '';
            
            // Remove active class from all role buttons
            document.querySelectorAll('.btn-role').forEach(btn => {
                btn.classList.remove('active');
            });
        }
        
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        function validateForm() {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();
            
            if (!selectedRole) {
                showError('Please select a role first');
                goBackToRoles();
                return false;
            }
            
            if (!username) {
                showError('Please enter your username');
                document.getElementById('username').focus();
                return false;
            }
            
            if (!password) {
                showError('Please enter your password');
                document.getElementById('password').focus();
                return false;
            }
            
            // Show loading state
            const loginBtn = document.getElementById('loginButton');
            const loginText = document.getElementById('loginText');
            const originalText = loginText.textContent;
            
            loginBtn.disabled = true;
            loginText.innerHTML = '<span class="loading-spinner"></span> Logging in...';
            
            // Form will submit normally after this
            return true;
        }
        
        function showError(message) {
            let errorDiv = document.querySelector('.error-message');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                const roleSelection = document.getElementById('roleSelection');
                roleSelection.insertBefore(errorDiv, roleSelection.querySelector('h2'));
            }
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
            errorDiv.style.display = 'block';
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 5000);
        }
        
        // Clear error when user starts typing
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', function() {
                const errorDiv = document.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            });
        });
        
        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>