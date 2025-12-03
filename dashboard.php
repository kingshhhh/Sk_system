<?php
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

$role = $_SESSION['role'];

// Redirect to role-specific dashboard
switch($role) {
    case 'admin':
        header("Location: admin/dashboard.php");
        break;
    case 'chairman':
        header("Location: chairman/dashboard.php");
        break;
    case 'treasurer':
        header("Location: treasurer/dashboard.php");
        break;
    case 'secretary':
        header("Location: secretary/dashboard.php");
        break;
    default:
        header("Location: login.php");
        break;
}
exit();
?>