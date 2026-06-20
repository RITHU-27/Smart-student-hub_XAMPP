<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$user_id = intval($_GET['user_id']);
$user_type = sanitizeInput($_GET['user_type']); // 'student', 'faculty', or 'admin'

if ($user_id === 0 || empty($user_type)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID or user type']);
    exit();
}

if (!in_array($user_type, ['student', 'faculty', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Get user details based on type
    if ($user_type === 'student') {
        $stmt = $conn->prepare("SELECT s.*, u.username, u.email, u.created_at as user_created_at,
            COUNT(a.achievement_id) as total_achievements,
            SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_achievements,
            SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_achievements,
            SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_achievements
            FROM student s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN achievements a ON s.student_id = a.student_id
            WHERE s.user_id = ?
            GROUP BY s.student_id, s.name, s.register_number, s.department, s.year, s.phone_number, s.created_at, u.username, u.email, u.created_at");
        $stmt->bind_param("i", $user_id);
        
    } elseif ($user_type === 'faculty') {
        $stmt = $conn->prepare("SELECT f.*, u.username, u.email, u.created_at as user_created_at,
            COUNT(a.achievement_id) as total_reviews,
            SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_reviews,
            SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_reviews,
            SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_reviews
            FROM faculty f
            JOIN users u ON f.user_id = u.user_id
            LEFT JOIN achievements a ON f.faculty_id = a.faculty_id
            WHERE f.user_id = ?
            GROUP BY f.faculty_id, f.faculty_name, f.designation, f.department, f.phone_number, f.created_at, u.username, u.email, u.created_at");
        $stmt->bind_param("i", $user_id);
        
    } else { // admin
        $stmt = $conn->prepare("SELECT a.*, u.username, u.email, u.created_at as user_created_at
            FROM admin a
            JOIN users u ON a.user_id = u.user_id
            WHERE a.user_id = ?");
        $stmt->bind_param("i", $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        $stmt->close();
        $database->close();
        exit();
    }
    
    $user_data = $result->fetch_assoc();
    $stmt->close();
    
    // Get recent achievements for students
    if ($user_type === 'student') {
        $recent_stmt = $conn->prepare("SELECT a.*, f.faculty_name 
            FROM achievements a 
            LEFT JOIN faculty f ON a.faculty_id = f.faculty_id 
            WHERE a.student_id = ? 
            ORDER BY a.created_at DESC LIMIT 5");
        $recent_stmt->bind_param("i", $user_data['student_id']);
        $recent_stmt->execute();
        $user_data['recent_achievements'] = $recent_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $recent_stmt->close();
    }
    
    // Get recent reviews for faculty
    if ($user_type === 'faculty') {
        $recent_stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number 
            FROM achievements a 
            JOIN student s ON a.student_id = s.student_id 
            WHERE a.faculty_id = ? 
            ORDER BY a.updated_at DESC LIMIT 5");
        $recent_stmt->bind_param("i", $user_data['faculty_id']);
        $recent_stmt->execute();
        $user_data['recent_reviews'] = $recent_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $recent_stmt->close();
    }
    
    echo json_encode(['success' => true, 'user_data' => $user_data]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to get user details: ' . $e->getMessage()]);
}

$database->close();
?>
