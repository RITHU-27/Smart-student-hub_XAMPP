<?php
$page_title = 'Manage Users';
require_once '../includes/header.php';
require_once '../config/database.php';

$success_message = '';
$error_message = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = sanitizeInput($_POST['action']);
    
    if ($action === 'delete_user') {
        $user_id = intval($_POST['user_id']);
        
        $database = new Database();
        $conn = $database->getConnection();
        
        // Check if user has achievements
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM student s JOIN achievements a ON s.student_id = a.student_id WHERE s.user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result['count'] > 0) {
            $error_message = "Cannot delete user with existing achievements.";
        } else {
            // Delete user (cascade will delete related records)
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $success_message = "User deleted successfully!";
            } else {
                $error_message = "Failed to delete user.";
            }
        }
        
        $stmt->close();
        $database->close();
    }
}

// Get users with filters
$database = new Database();
$conn = $database->getConnection();

$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitizeInput($_GET['role']) : '';

// Build query
$query = "SELECT u.user_id, u.username, u.email, u.role, u.created_at,
          CASE 
            WHEN u.role = 'student' THEN s.name
            WHEN u.role = 'faculty' THEN f.faculty_name
            WHEN u.role = 'admin' THEN a.admin_name
          END as display_name
          FROM users u
          LEFT JOIN student s ON u.user_id = s.user_id
          LEFT JOIN faculty f ON u.user_id = f.user_id
          LEFT JOIN admin a ON u.user_id = a.user_id
          WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.email LIKE ? OR display_name LIKE ?)";
    $types .= "sss";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($role_filter)) {
    $query .= " AND u.role = ?";
    $types .= "s";
    $params[] = $role_filter;
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

$stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Users</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
            <a href="register.php" class="btn btn-sm btn-primary">
                <i class="fas fa-user-plus me-1"></i> Add New User
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Users</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-6">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search by username, email, or name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
                <select class="form-select" name="role">
                    <option value="">All Roles</option>
                    <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Students</option>
                    <option value="faculty" <?php echo $role_filter === 'faculty' ? 'selected' : ''; ?>>Faculty</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admins</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">System Users</h6>
        <div>
            <button class="btn btn-sm btn-outline-primary" onclick="printReport()">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <button class="btn btn-sm btn-outline-success" onclick="exportToCSV('usersTable', 'users.csv')">
                <i class="fas fa-download me-1"></i> Export
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($success_message)): ?>
            <?php echo displayAlert($success_message, 'success'); ?>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <?php echo displayAlert($error_message, 'danger'); ?>
        <?php endif; ?>
        
        <?php if ($users->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered" id="usersTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($user['display_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php 
                                    $badge_class = $user['role'] === 'admin' ? 'danger' : 
                                                  ($user['role'] === 'faculty' ? 'info' : 'primary');
                                    echo "<span class='badge bg-$badge_class'>" . ucfirst($user['role']) . "</span>";
                                    ?>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" onclick="viewUser(<?php echo $user['user_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-warning" onclick="editUser(<?php echo $user['user_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($user['role'] !== 'admin' || $user['user_id'] != $_SESSION['user_id']): ?>
                                            <button class="btn btn-outline-danger" onclick="deleteUser(<?php echo $user['user_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No users found</h4>
                <p class="text-muted">Try adjusting your filters or add new users to the system.</p>
                <a href="register.php" class="btn btn-primary">
                    <i class="fas fa-user-plus me-2"></i>Add First User
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this user?</p>
                <p class="text-warning"><strong>Warning:</strong> This action cannot be undone and will remove all associated data.</p>
            </div>
            <form method="POST" action="" id="deleteForm">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" id="deleteUserId">
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Delete User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        document.getElementById('deleteUserId').value = userId;
        document.getElementById('deleteForm').submit();
    }
}

function viewUser(userId) {
    // Implementation for viewing user details
    window.location.href = 'view_user.php?id=' + userId;
}

function editUser(userId) {
    // Implementation for editing user
    window.location.href = 'edit_user.php?id=' + userId;
}
</script>

<?php require_once '../includes/footer.php'; ?>
