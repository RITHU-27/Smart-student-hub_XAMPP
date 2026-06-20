<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in and is admin
requireLogin();
if (getUserRole() !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$user_id = intval($_POST['user_id']);
$user_type = sanitizeInput($_POST['user_type']); // 'student', 'faculty', or 'admin'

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
    // Start transaction
    $conn->begin_transaction();
    
    // Check if user exists and get details
    if ($user_type === 'student') {
        $stmt = $conn->prepare("SELECT s.user_id, COUNT(*) as achievement_count FROM student s 
            LEFT JOIN achievements a ON s.student_id = a.student_id WHERE s.user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            $stmt->close();
            $database->close();
            exit();
        }
        
        if ($result['achievement_count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete student with existing achievements']);
            $stmt->close();
            $database->close();
            exit();
        }
        
    } elseif ($user_type === 'faculty') {
        $stmt = $conn->prepare("SELECT COUNT(*) as review_count FROM faculty f 
            LEFT JOIN achievements a ON f.faculty_id = a.faculty_id WHERE f.user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Faculty not found']);
            $stmt->close();
            $database->close();
            exit();
        }
        
        // Allow deletion even if faculty has reviews, but update achievements first
        $stmt = $conn->prepare("UPDATE achievements SET faculty_id = NULL WHERE faculty_id IN (SELECT faculty_id FROM faculty WHERE user_id = ?)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        
    } elseif ($user_type === 'admin') {
        $stmt = $conn->prepare("SELECT COUNT(*) as admin_count FROM admin WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
            $stmt->close();
            $database->close();
            exit();
        }
        
        // Don't allow deletion if this is the last admin
        $count_stmt = $conn->prepare("SELECT COUNT(*) as total_admins FROM admin");
        $count_stmt->execute();
        $total_admins = $count_stmt->get_result()->fetch_assoc()['total_admins'];
        $count_stmt->close();
        
        if ($total_admins <= 1) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete the last admin user']);
            $stmt->close();
            $database->close();
            exit();
        }
    }
    
    $stmt->close();
    
    // Delete from role-specific table
    if ($user_type === 'student') {
        $stmt = $conn->prepare("DELETE FROM student WHERE user_id = ?");
    } elseif ($user_type === 'faculty') {
        $stmt = $conn->prepare("DELETE FROM faculty WHERE user_id = ?");
    } else {
        $stmt = $conn->prepare("DELETE FROM admin WHERE user_id = ?");
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Delete from users table
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
    
} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete user: ' . $e->getMessage()]);
}

$database->close();
?>
