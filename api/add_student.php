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

// Get form data
$name = sanitizeInput($_POST['name']);
$register_number = sanitizeInput($_POST['register_number']);
$email = sanitizeInput($_POST['email']);
$username = sanitizeInput($_POST['username']);
$password = $_POST['password'];
$department = sanitizeInput($_POST['department']);
$year = intval($_POST['year']);
$phone_number = sanitizeInput($_POST['phone_number']);

// Validate inputs
if (empty($name) || empty($register_number) || empty($email) || empty($username) || empty($password) || empty($department) || empty($year)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
    exit();
}

if (!validateEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
    exit();
}

if ($year < 1 || $year > 4) {
    echo json_encode(['success' => false, 'message' => 'Year must be between 1 and 4']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if register number already exists
    $stmt = $conn->prepare("SELECT student_id FROM student WHERE register_number = ?");
    $stmt->bind_param("s", $register_number);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Register number already exists']);
        $stmt->close();
        $database->close();
        exit();
    }
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        $stmt->close();
        $database->close();
        exit();
    }
    
    // Check if username already exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already exists']);
        $stmt->close();
        $database->close();
        exit();
    }
    
    $stmt->close();
    
    // Start transaction
    $conn->begin_transaction();
    
    // Insert into users table
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'student')");
    $stmt->bind_param("sss", $username, $email, $hashed_password);
    $stmt->execute();
    $user_id = $conn->insert_id;
    $stmt->close();
    
    // Insert into student table
    $stmt = $conn->prepare("INSERT INTO student (user_id, name, register_number, department, year, phone_number) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssis", $user_id, $name, $register_number, $department, $year, $phone_number);
    $stmt->execute();
    $student_id = $conn->insert_id;
    $stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Student added successfully', 'student_id' => $student_id]);
    
} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to add student: ' . $e->getMessage()]);
}

$database->close();
?>
