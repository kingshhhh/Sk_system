<?php
session_start();

// Authentication functions
function redirectIfNotLoggedIn() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
}

function redirectBasedOnRole($allowedRoles) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: ../login.php");
        exit();
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        // Redirect to appropriate dashboard based on role
        switch($_SESSION['role']) {
            case 'admin':
                header("Location: ../admin/dashboard.php");
                break;
            case 'chairman':
                header("Location: ../chairman/dashboard.php");
                break;
            case 'treasurer':
                header("Location: ../treasurer/dashboard.php");
                break;
            case 'secretary':
                header("Location: ../secretary/dashboard.php");
                break;
            default:
                header("Location: ../login.php");
                break;
        }
        exit();
    }
}
?>