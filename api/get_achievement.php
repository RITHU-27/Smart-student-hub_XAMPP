<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
requireLogin();

$achievement_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($achievement_id === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid achievement ID']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get achievement details with student information
$stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number, s.year, s.department 
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE a.achievement_id = ?");
$stmt->bind_param("i", $achievement_id);
$stmt->execute();
$achievement = $stmt->get_result()->fetch_assoc();

if ($achievement) {
    echo json_encode(['success' => true, 'achievement' => $achievement]);
} else {
    echo json_encode(['success' => false, 'message' => 'Achievement not found']);
}

$stmt->close();
$database->close();
?>
