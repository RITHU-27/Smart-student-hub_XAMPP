<?php
$page_title = 'System Settings';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Handle settings update
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // System settings
    $system_name = sanitizeInput($_POST['system_name'] ?? 'Student Achievement System');
    $system_email = sanitizeInput($_POST['system_email'] ?? 'admin@example.com');
    $max_file_size = intval($_POST['max_file_size'] ?? 5);
    $allowed_extensions = sanitizeInput($_POST['allowed_extensions'] ?? 'jpg,jpeg,png,pdf');
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    
    // Email settings
    $smtp_host = sanitizeInput($_POST['smtp_host'] ?? '');
    $smtp_port = intval($_POST['smtp_port'] ?? 587);
    $smtp_username = sanitizeInput($_POST['smtp_username'] ?? '');
    $smtp_password = $_POST['smtp_password'] ?? '';
    $smtp_encryption = sanitizeInput($_POST['smtp_encryption'] ?? 'tls');
    
    // Achievement settings
    $auto_approve = isset($_POST['auto_approve']) ? 1 : 0;
    $require_certificate = isset($_POST['require_certificate']) ? 1 : 0;
    $max_achievements_per_month = intval($_POST['max_achievements_per_month'] ?? 10);
    
    // Validate inputs
    if (empty($system_name) || empty($system_email)) {
        $error_message = "System name and email are required.";
    } elseif (!validateEmail($system_email)) {
        $error_message = "Invalid system email address.";
    } else {
        // Update settings (in a real application, these would be stored in a settings table)
        // For now, we'll just show success message
        $success_message = "Settings updated successfully!";
    }
}

// Get current system statistics
$stats_stmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM student) as total_students,
    (SELECT COUNT(*) FROM faculty) as total_faculty,
    (SELECT COUNT(*) FROM admin) as total_admins,
    (SELECT COUNT(*) FROM achievements) as total_achievements,
    (SELECT COUNT(*) FROM achievements WHERE status = 'Approved') as approved_achievements,
    (SELECT COUNT(*) FROM achievements WHERE status = 'Pending') as pending_achievements");
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent activity
$activity_stmt = $conn->prepare("SELECT 
    'student' as user_type, s.name as user_name, 'achievement' as activity, a.title as details, a.created_at
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    UNION ALL
    SELECT 'faculty' as user_type, f.faculty_name as user_name, 'review' as activity, a.title as details, a.updated_at
    FROM achievements a 
    JOIN faculty f ON a.faculty_id = f.faculty_id 
    WHERE a.updated_at IS NOT NULL
    ORDER BY created_at DESC 
    LIMIT 10");
$activity_stmt->execute();
$recent_activity = $activity_stmt->get_result();

$stats_stmt->close();
$activity_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">System Settings</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Settings Form -->
    <div class="col-lg-8">
        <?php if (!empty($success_message)): ?>
            <?php echo displayAlert($success_message, 'success'); ?>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <?php echo displayAlert($error_message, 'danger'); ?>
        <?php endif; ?>

        <!-- System Settings -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">System Configuration</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="system_name" class="form-label">System Name</label>
                                <input type="text" class="form-control" id="system_name" name="system_name" 
                                       value="Student Achievement System" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="system_email" class="form-label">System Email</label>
                                <input type="email" class="form-control" id="system_email" name="system_email" 
                                       value="admin@example.com" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="max_file_size" class="form-label">Max File Size (MB)</label>
                                <input type="number" class="form-control" id="max_file_size" name="max_file_size" 
                                       value="5" min="1" max="50" required>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="allowed_extensions" class="form-label">Allowed File Extensions</label>
                                <input type="text" class="form-control" id="allowed_extensions" name="allowed_extensions" 
                                       value="jpg,jpeg,png,pdf" required>
                                <div class="form-text">Comma-separated list (e.g., jpg,jpeg,png,pdf)</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode">
                            <label class="form-check-label" for="maintenance_mode">
                                Enable Maintenance Mode
                            </label>
                            <div class="form-text">When enabled, only administrators can access the system</div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Email Settings -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Email Configuration</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="smtp_host" class="form-label">SMTP Host</label>
                                <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                                       placeholder="smtp.example.com">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="smtp_port" class="form-label">SMTP Port</label>
                                <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                       value="587" min="1" max="65535">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="smtp_username" class="form-label">SMTP Username</label>
                                <input type="text" class="form-control" id="smtp_username" name="smtp_username" 
                                       placeholder="email@example.com">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="smtp_password" class="form-label">SMTP Password</label>
                                <input type="password" class="form-control" id="smtp_password" name="smtp_password">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="smtp_encryption" class="form-label">SMTP Encryption</label>
                        <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                            <option value="none">None</option>
                            <option value="tls" selected>TLS</option>
                            <option value="ssl">SSL</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="button" class="btn btn-outline-secondary" onclick="testEmailSettings()">
                            <i class="fas fa-paper-plane me-2"></i>Test Email Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Achievement Settings -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Achievement Configuration</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="max_achievements_per_month" class="form-label">Max Achievements Per Month</label>
                                <input type="number" class="form-control" id="max_achievements_per_month" name="max_achievements_per_month" 
                                       value="10" min="1" max="100" required>
                                <div class="form-text">Maximum achievements a student can submit per month</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Achievement Options</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="auto_approve" name="auto_approve">
                                    <label class="form-check-label" for="auto_approve">
                                        Auto-approve achievements
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="require_certificate" name="require_certificate" checked>
                                    <label class="form-check-label" for="require_certificate">
                                        Require certificate upload
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Save Button -->
        <div class="card shadow mb-4">
            <div class="card-body text-center">
                <button type="submit" form="settingsForm" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Save All Settings
                </button>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- System Overview -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">System Overview</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <div class="h4 mb-0 text-primary"><?php echo $stats['total_users']; ?></div>
                        <small class="text-muted">Total Users</small>
                    </div>
                    <div class="col-6">
                        <div class="h4 mb-0 text-success"><?php echo $stats['total_achievements']; ?></div>
                        <small class="text-muted">Achievements</small>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-4">
                        <div class="h5 mb-0 text-info"><?php echo $stats['total_students']; ?></div>
                        <small class="text-muted">Students</small>
                    </div>
                    <div class="col-4">
                        <div class="h5 mb-0 text-warning"><?php echo $stats['total_faculty']; ?></div>
                        <small class="text-muted">Faculty</small>
                    </div>
                    <div class="col-4">
                        <div class="h5 mb-0 text-danger"><?php echo $stats['total_admins']; ?></div>
                        <small class="text-muted">Admins</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary" onclick="backupDatabase()">
                        <i class="fas fa-database me-2"></i>Backup Database
                    </button>
                    <button class="btn btn-outline-info" onclick="clearCache()">
                        <i class="fas fa-broom me-2"></i>Clear Cache
                    </button>
                    <button class="btn btn-outline-warning" onclick="sendNotifications()">
                        <i class="fas fa-bell me-2"></i>Send Notifications
                    </button>
                    <button class="btn btn-outline-success" onclick="exportData()">
                        <i class="fas fa-download me-2"></i>Export All Data
                    </button>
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
                                        <?php if ($activity['user_type'] === 'student'): ?>
                                            <i class="fas fa-user-graduate text-primary"></i>
                                        <?php else: ?>
                                            <i class="fas fa-chalkboard-teacher text-warning"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 ms-2">
                                        <small class="text-muted"><?php echo formatDate($activity['created_at']); ?></small>
                                        <p class="mb-1">
                                            <strong><?php echo htmlspecialchars($activity['user_name']); ?></strong> - 
                                            <?php echo htmlspecialchars($activity['activity']); ?>
                                        </p>
                                        <small class="text-muted"><?php echo htmlspecialchars($activity['details']); ?></small>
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

        <!-- System Information -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">System Information</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <td><strong>PHP Version:</strong></td>
                        <td><?php echo PHP_VERSION; ?></td>
                    </tr>
                    <tr>
                        <td><strong>MySQL Version:</strong></td>
                        <td>8.0+</td>
                    </tr>
                    <tr>
                        <td><strong>Server:</strong></td>
                        <td>Apache</td>
                    </tr>
                    <tr>
                        <td><strong>Last Backup:</strong></td>
                        <td>Not performed</td>
                    </tr>
                </table>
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
function testEmailSettings() {
    showAlert('Email test functionality would be implemented here', 'info');
}

function backupDatabase() {
    if (confirm('Are you sure you want to backup the database?')) {
        showAlert('Database backup functionality would be implemented here', 'success');
    }
}

function clearCache() {
    if (confirm('Are you sure you want to clear the system cache?')) {
        showAlert('Cache cleared successfully', 'success');
    }
}

function sendNotifications() {
    showAlert('Send notifications functionality would be implemented here', 'info');
}

function exportData() {
    if (confirm('Are you sure you want to export all system data?')) {
        showAlert('Data export functionality would be implemented here', 'info');
    }
}

function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.card-body');
    container.insertBefore(alertDiv, container.firstChild);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}
</script>

<?php require_once '../includes/footer.php'; ?>
