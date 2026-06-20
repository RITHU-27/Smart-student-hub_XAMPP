<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
requireLogin();

// Only students can delete their own achievements
if (getUserRole() !== 'student') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$achievement_id = intval($_POST['achievement_id']);

if ($achievement_id === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid achievement ID']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get student ID and verify ownership
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT a.achievement_id FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE a.achievement_id = ? AND s.user_id = ? AND a.status = 'Pending'");
$stmt->bind_param("ii", $achievement_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Achievement not found or cannot be deleted']);
    $stmt->close();
    $database->close();
    exit();
}

// Delete the achievement
$stmt = $conn->prepare("DELETE FROM achievements WHERE achievement_id = ?");
$stmt->bind_param("i", $achievement_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Achievement deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete achievement']);
}

$stmt->close();
$database->close();
?>
