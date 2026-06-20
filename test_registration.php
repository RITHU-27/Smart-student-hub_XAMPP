<?php
// Simple test script to debug registration issues
require_once 'config/database.php';
require_once 'config/functions.php';

echo "<h2>Registration Debug Test</h2>";

// Test 1: Database Connection
echo "<h3>1. Testing Database Connection</h3>";
try {
    $database = new Database();
    $conn = $database->getConnection();
    if ($conn->connect_error) {
        echo "<p style='color: red;'>Database connection failed: " . $conn->connect_error . "</p>";
    } else {
        echo "<p style='color: green;'>Database connection successful!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Database connection error: " . $e->getMessage() . "</p>";
}

// Test 2: Check if tables exist
echo "<h3>2. Checking Database Tables</h3>";
$tables = ['users', 'student', 'faculty', 'admin'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>Table '$table' does NOT exist</p>";
    }
}

// Test 3: Check users table structure
echo "<h3>3. Checking Users Table Structure</h3>";
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Could not describe users table: " . $conn->error . "</p>";
}

// Test 4: Try a simple INSERT
echo "<h3>4. Testing Simple User Insert</h3>";
try {
    $test_username = "test_user_" . time();
    $test_email = "test_" . time() . "@example.com";
    $test_password = password_hash("test123", PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        echo "<p style='color: red;'>Prepare failed: " . $conn->error . "</p>";
    } else {
        $stmt->bind_param("ssss", $test_username, $test_password, $test_email, $role);
        $role = "student";
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>Test user insert successful! User ID: " . $conn->insert_id . "</p>";
            
            // Clean up - delete the test user
            $conn->query("DELETE FROM users WHERE username = '$test_username'");
            echo "<p style='color: blue;'>Test user cleaned up</p>";
        } else {
            echo "<p style='color: red;'>Execute failed: " . $stmt->error . "</p>";
        }
        $stmt->close();
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Insert test error: " . $e->getMessage() . "</p>";
}

// Test 5: Check current users
echo "<h3>5. Current Users in Database</h3>";
$result = $conn->query("SELECT user_id, username, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
if ($result) {
    if ($result->num_rows > 0) {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['user_id']}</td><td>{$row['username']}</td><td>{$row['email']}</td><td>{$row['role']}</td><td>{$row['created_at']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No users found in database</p>";
    }
} else {
    echo "<p style='color: red;'>Query failed: " . $conn->error . "</p>";
}

$database->close();
echo "<h3>Debug Complete!</h3>";
echo "<p><a href='register.php'>Back to Registration</a></p>";
?>
