<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

// Start session and check if admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode([]);
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get barangays that already have SK Chairmen
$query = "SELECT barangay FROM users WHERE role = 'chairman' AND barangay IS NOT NULL";
$stmt = $db->prepare($query);
$stmt->execute();
$taken_barangays = $stmt->fetchAll(PDO::FETCH_COLUMN);

header('Content-Type: application/json');
echo json_encode($taken_barangays);
?>