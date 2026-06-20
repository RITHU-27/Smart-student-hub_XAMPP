<?php
$page_title = 'Faculty Profile';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get faculty information
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get faculty details
$stmt = $conn->prepare("SELECT f.*, u.email, u.username FROM faculty f 
    JOIN users u ON f.user_id = u.user_id WHERE f.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$faculty = $stmt->get_result()->fetch_assoc();

// Handle profile update
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $faculty_name = sanitizeInput($_POST['faculty_name']);
    $designation = sanitizeInput($_POST['designation']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($faculty_name) || empty($designation)) {
        $error_message = "Name and designation are required.";
    } else {
        // Update faculty profile
        $stmt = $conn->prepare("UPDATE faculty f JOIN users u ON f.user_id = u.user_id 
            SET f.faculty_name = ?, f.designation = ?, f.updated_at = CURRENT_TIMESTAMP 
            WHERE f.user_id = ?");
        $stmt->bind_param("ssi", $faculty_name, $designation, $user_id);
        
        if ($stmt->execute()) {
            $success_message = "Profile updated successfully!";
            
            // Refresh faculty data
            $stmt = $conn->prepare("SELECT f.*, u.email, u.username FROM faculty f 
                JOIN users u ON f.user_id = u.user_id WHERE f.user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $faculty = $stmt->get_result()->fetch_assoc();
        } else {
            $error_message = "Failed to update profile. Please try again.";
        }
        
        $stmt->close();
    }
    
    // Handle password change if provided
    if (!empty($current_password) && !empty($new_password)) {
        if (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } else {
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if (password_verify($current_password, $user['password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $stmt->bind_param("si", $hashed_password, $user_id);
                
                if ($stmt->execute()) {
                    $success_message .= " Password changed successfully!";
                } else {
                    $error_message = "Failed to change password.";
                }
            } else {
                $error_message = "Current password is incorrect.";
            }
            
            $stmt->close();
        }
    }
}

// Get faculty statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total_reviews,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
    SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_count
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? AND a.faculty_id = ?");
$stats_stmt->bind_param("si", $faculty['department'], $faculty['faculty_id']);
$stats_stmt->execute();
$review_stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent activity
$activity_stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number 
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? AND a.faculty_id = ? 
    ORDER BY a.updated_at DESC LIMIT 10");
$activity_stmt->bind_param("si", $faculty['department'], $faculty['faculty_id']);
$activity_stmt->execute();
$recent_activity = $activity_stmt->get_result();

$stmt->close();
$stats_stmt->close();
$activity_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">My Profile</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Profile Form -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Profile Information</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($success_message)): ?>
                    <?php echo displayAlert($success_message, 'success'); ?>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <?php echo displayAlert($error_message, 'danger'); ?>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="faculty_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="faculty_name" name="faculty_name" 
                                       value="<?php echo htmlspecialchars($faculty['faculty_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="designation" class="form-label">Designation *</label>
                                <input type="text" class="form-control" id="designation" name="designation" 
                                       value="<?php echo htmlspecialchars($faculty['designation']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($faculty['email']); ?>" readonly>
                                <div class="form-text">Email cannot be changed here. Contact administrator.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($faculty['username']); ?>" readonly>
                                <div class="form-text">Username cannot be changed here. Contact administrator.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <input type="text" class="form-control" id="department" name="department" 
                                       value="<?php echo htmlspecialchars($faculty['department']); ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <!-- Phone number field removed -->
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" 
                                       placeholder="Enter to change password">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       placeholder="Enter new password">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm new password">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="reset" class="btn btn-secondary">Reset</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Profile Card -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Profile Summary</h6>
            </div>
            <div class="card-body text-center">
                <img src="https://picsum.photos/seed/faculty<?php echo $faculty['faculty_id']; ?>/150/150.jpg" 
                     class="rounded-circle mb-3" alt="Profile" width="120" height="120">
                <h5><?php echo htmlspecialchars($faculty['faculty_name']); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($faculty['designation']); ?></p>
                <p class="mb-1"><strong>Department:</strong> <?php echo htmlspecialchars($faculty['department']); ?></p>
                <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($faculty['email']); ?></p>
                <p class="mb-0"><strong>Member Since:</strong> <?php echo formatDate($faculty['created_at']); ?></p>
            </div>
        </div>

        <!-- Review Statistics -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Review Statistics</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <div class="h4 mb-0 text-primary"><?php echo $review_stats['total_reviews']; ?></div>
                        <small class="text-muted">Total Reviews</small>
                    </div>
                    <div class="col-6">
                        <div class="h4 mb-0 text-success"><?php echo $review_stats['approved_count']; ?></div>
                        <small class="text-muted">Approved</small>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <div class="h4 mb-0 text-warning"><?php echo $review_stats['pending_count']; ?></div>
                        <small class="text-muted">Pending</small>
                    </div>
                    <div class="col-6">
                        <div class="h4 mb-0 text-danger"><?php echo $review_stats['rejected_count']; ?></div>
                        <small class="text-muted">Rejected</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
            </div>
            <div class="card-body">
                <?php if ($recent_activity->num_rows > 0): ?>
                    <div class="timeline">
                        <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                            <div class="timeline-item mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <?php if ($activity['status'] === 'Approved'): ?>
                                            <i class="fas fa-check-circle text-success"></i>
                                        <?php elseif ($activity['status'] === 'Rejected'): ?>
                                            <i class="fas fa-times-circle text-danger"></i>
                                        <?php else: ?>
                                            <i class="fas fa-clock text-warning"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 ms-2">
                                        <small class="text-muted"><?php echo formatDate($activity['updated_at']); ?></small>
                                        <p class="mb-1">
                                            <strong><?php echo htmlspecialchars($activity['student_name']); ?></strong> - 
                                            <?php echo htmlspecialchars($activity['title']); ?>
                                        </p>
                                        <?php echo getStatusBadge($activity['status']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No recent activity.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.timeline-item {
    border-left: 2px solid #e3e6f0;
    padding-left: 15px;
    position: relative;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -6px;
    top: 8px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #4e73df;
}
</style>

<script>
// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

// Show password strength indicator
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    
    // You can add a password strength indicator here if needed
    console.log('Password strength:', strength);
});

function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 6) strength++;
    if (password.length >= 10) strength++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    return strength;
}
</script>

<?php require_once '../includes/footer.php'; ?>
