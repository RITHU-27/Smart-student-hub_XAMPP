<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
requireLogin();

// Only faculty can update achievements
if (getUserRole() !== 'faculty') {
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
$status = sanitizeInput($_POST['status']);
$remarks = sanitizeInput($_POST['remarks']);

if (empty($achievement_id) || empty($status) || empty($remarks)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

if (!in_array($status, ['Approved', 'Rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get faculty ID
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT faculty_id FROM faculty WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$faculty = $stmt->get_result()->fetch_assoc();
$faculty_id = $faculty['faculty_id'];

// Update achievement
$stmt = $conn->prepare("UPDATE achievements SET status = ?, remarks = ?, faculty_id = ?, updated_at = CURRENT_TIMESTAMP WHERE achievement_id = ?");
$stmt->bind_param("ssii", $status, $remarks, $faculty_id, $achievement_id);

if ($stmt->execute()) {
    $message = $status === 'Approved' ? 
        'Achievement approved successfully!' : 
        'Achievement rejected with remarks.';
    
    echo json_encode(['success' => true, 'message' => $message]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update achievement']);
}

$stmt->close();
$database->close();
?>
