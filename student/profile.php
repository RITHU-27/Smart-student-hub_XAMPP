<?php
$page_title = 'My Profile';
require_once '../includes/header.php';
require_once '../config/database.php';

$success_message = '';
$error_message = '';

// Get student information
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $phone_number = sanitizeInput($_POST['phone_number']);
    
    if (empty($name)) {
        $error_message = "Name is required.";
    } else {
        $stmt = $conn->prepare("UPDATE student SET name = ?, phone_number = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $name, $phone_number, $user_id);
        
        if ($stmt->execute()) {
            $success_message = "Profile updated successfully!";
        } else {
            $error_message = "Failed to update profile. Please try again.";
        }
        
        $stmt->close();
    }
}

// Get student details
$stmt = $conn->prepare("SELECT s.*, u.email, u.username FROM student s JOIN users u ON s.user_id = u.user_id WHERE s.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$stmt->close();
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
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" 
                                       value="<?php echo htmlspecialchars($student['username']); ?>" readonly>
                                <small class="form-text text-muted">Username cannot be changed</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" 
                                       value="<?php echo htmlspecialchars($student['email']); ?>" readonly>
                                <small class="form-text text-muted">Email cannot be changed</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($student['name']); ?>" required>
                                <div class="invalid-feedback">Please provide your full name.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="register_number" class="form-label">Register Number</label>
                                <input type="text" class="form-control" id="register_number" 
                                       value="<?php echo htmlspecialchars($student['register_number']); ?>" readonly>
                                <small class="form-text text-muted">Register number cannot be changed</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <input type="text" class="form-control" id="department" 
                                       value="<?php echo htmlspecialchars($student['department']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input type="text" class="form-control" id="year" 
                                       value="<?php echo htmlspecialchars($student['year']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="phone_number" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                                       value="<?php echo htmlspecialchars($student['phone_number']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Profile Picture</h6>
            </div>
            <div class="card-body text-center">
                <img src="https://picsum.photos/seed/student<?php echo $student['student_id']; ?>/200/200.jpg" 
                     class="rounded-circle mb-3" alt="Profile" width="150" height="150">
                <h6><?php echo htmlspecialchars($student['name']); ?></h6>
                <p class="text-muted"><?php echo htmlspecialchars($student['register_number']); ?></p>
                <button class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-camera me-2"></i>Change Photo
                </button>
            </div>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Account Statistics</h6>
            </div>
            <div class="card-body">
                <?php
                // Get achievement statistics
                $database = new Database();
                $conn = $database->getConnection();
                
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending
                    FROM achievements WHERE student_id = ?");
                $stmt->bind_param("i", $student['student_id']);
                $stmt->execute();
                $stats = $stmt->get_result()->fetch_assoc();
                
                $stmt->close();
                $database->close();
                ?>
                
                <div class="text-center mb-3">
                    <h4 class="text-primary"><?php echo $stats['total']; ?></h4>
                    <p class="text-muted mb-0">Total Achievements</p>
                </div>
                
                <div class="row text-center">
                    <div class="col-6">
                        <div class="border-end">
                            <h5 class="text-success"><?php echo $stats['approved']; ?></h5>
                            <small class="text-muted">Approved</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <h5 class="text-warning"><?php echo $stats['pending']; ?></h5>
                        <small class="text-muted">Pending</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="add_achievement.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Achievement
                    </a>
                    <a href="my_achievements.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>View Achievements
                    </a>
                    <button class="btn btn-outline-danger">
                        <i class="fas fa-key me-2"></i>Change Password
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
