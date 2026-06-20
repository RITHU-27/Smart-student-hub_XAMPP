<?php
$page_title = 'All Achievements';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Handle search and filter
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$department_filter = isset($_GET['department']) ? sanitizeInput($_GET['department']) : '';
$date_from = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : '';

// Get categories for filter
$category_stmt = $conn->prepare("SELECT DISTINCT category FROM achievements ORDER BY category");
$category_stmt->execute();
$categories = $category_stmt->get_result();

// Build query
$query = "SELECT a.*, s.name as student_name, s.register_number, s.department, s.year,
    f.faculty_name, u.email as student_email
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    LEFT JOIN faculty f ON a.faculty_id = f.faculty_id
    LEFT JOIN users u ON s.user_id = u.user_id
    WHERE 1=1";
$params = [""];

if (!empty($search)) {
    $query .= " AND (a.title LIKE ? OR s.name LIKE ? OR s.register_number LIKE ?)";
    $params[0] .= "sss";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND a.status = ?";
    $params[0] .= "s";
    $params[] = $status_filter;
}

if (!empty($category_filter)) {
    $query .= " AND a.category = ?";
    $params[0] .= "s";
    $params[] = $category_filter;
}

if (!empty($department_filter)) {
    $query .= " AND s.department = ?";
    $params[0] .= "s";
    $params[] = $department_filter;
}

if (!empty($date_from)) {
    $query .= " AND a.date >= ?";
    $params[0] .= "s";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND a.date <= ?";
    $params[0] .= "s";
    $params[] = $date_to;
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($query);
if ($params[0]) {
    $stmt->bind_param($params[0], ...array_slice($params, 1));
}
$stmt->execute();
$achievements = $stmt->get_result();

// Get statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements");
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get department statistics
$dept_stats_stmt = $conn->prepare("SELECT 
    s.department,
    COUNT(*) as total,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    GROUP BY s.department 
    ORDER BY total DESC");
$dept_stats_stmt->execute();
$dept_stats = $dept_stats_stmt->get_result();

$stmt->close();
$stats_stmt->close();
$dept_stats_stmt->close();
$category_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">All Achievements</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
            <a href="reports.php" class="btn btn-sm btn-primary">
                <i class="fas fa-chart-bar me-1"></i> View Reports
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card dashboard-card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Achievements</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-trophy fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Approved</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['approved']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pending']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Rejected</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['rejected']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Department Statistics -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Department-wise Achievement Statistics</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Total</th>
                                <th>Approved</th>
                                <th>Pending</th>
                                <th>Rejected</th>
                                <th>Approval Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($dept = $dept_stats->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($dept['department']); ?></strong></td>
                                    <td><?php echo $dept['total']; ?></td>
                                    <td><?php echo $dept['approved']; ?></td>
                                    <td><?php echo $dept['pending']; ?></td>
                                    <td><?php echo $dept['rejected']; ?></td>
                                    <td>
                                        <?php 
                                        $rate = $dept['total'] > 0 ? round(($dept['approved'] / $dept['total']) * 100, 1) : 0;
                                        echo $rate . '%';
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="manage_students.php" class="btn btn-outline-primary">
                        <i class="fas fa-user-graduate me-2"></i>Manage Students
                    </a>
                    <a href="manage_faculty.php" class="btn btn-outline-info">
                        <i class="fas fa-chalkboard-teacher me-2"></i>Manage Faculty
                    </a>
                    <a href="reports.php" class="btn btn-outline-success">
                        <i class="fas fa-chart-bar me-2"></i>Generate Reports
                    </a>
                    <button class="btn btn-outline-warning" onclick="exportAchievements()">
                        <i class="fas fa-download me-2"></i>Export Data
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filters</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search achievements..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php while ($category = $categories->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($category['category']); ?>" 
                                <?php echo $category_filter === $category['category'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="department">
                    <option value="">All Departments</option>
                    <option value="Computer Science" <?php echo $department_filter === 'Computer Science' ? 'selected' : ''; ?>>Computer Science</option>
                    <option value="Information Technology" <?php echo $department_filter === 'Information Technology' ? 'selected' : ''; ?>>Information Technology</option>
                    <option value="Electronics" <?php echo $department_filter === 'Electronics' ? 'selected' : ''; ?>>Electronics</option>
                    <option value="Mechanical" <?php echo $department_filter === 'Mechanical' ? 'selected' : ''; ?>>Mechanical</option>
                    <option value="Civil" <?php echo $department_filter === 'Civil' ? 'selected' : ''; ?>>Civil</option>
                </select>
            </div>
            <div class="col-md-3">
                <div class="row g-2">
                    <div class="col-6">
                        <input type="date" class="form-control" name="date_from" 
                               placeholder="From date" value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div class="col-6">
                        <input type="date" class="form-control" name="date_to" 
                               placeholder="To date" value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                </div>
            </div>
        </form>
        <div class="row mt-2">
            <div class="col-12">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i> Apply Filters
                    </button>
                    <a href="all_achievements.php" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i> Clear Filters
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Achievements Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            Achievements List 
            <?php if (!empty($search) || !empty($status_filter) || !empty($category_filter) || !empty($department_filter)): ?>
                <small class="text-muted">(Filtered)</small>
            <?php endif; ?>
        </h6>
        <div class="text-muted">
            <i class="fas fa-trophy me-1"></i> 
            <span id="achievementCount"><?php echo $achievements->num_rows; ?></span> achievements
        </div>
    </div>
    <div class="card-body">
        <?php if ($achievements->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Achievement</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($achievement = $achievements->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="https://picsum.photos/seed/student<?php echo $achievement['student_id']; ?>/40/40.jpg" 
                                             class="rounded-circle me-3" alt="Student" width="40" height="40">
                                        <div>
                                            <strong><?php echo htmlspecialchars($achievement['student_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($achievement['register_number']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($achievement['title']); ?></strong>
                                        <?php if (!empty($achievement['description'])): ?>
                                            <br><small class="text-muted"><?php echo substr(htmlspecialchars($achievement['description']), 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($achievement['category']); ?></span>
                                </td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($achievement['department']); ?></span>
                                </td>
                                <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                <td>
                                    <?php if (!empty($achievement['faculty_name'])): ?>
                                        <?php echo htmlspecialchars($achievement['faculty_name']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not reviewed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-primary" onclick="viewAchievementDetails(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if (!empty($achievement['certificate_path'])): ?>
                                            <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                               target="_blank" class="btn btn-outline-success">
                                                <i class="fas fa-file"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button class="btn btn-outline-warning" onclick="editAchievement(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteAchievement(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-trophy fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No achievements found</h4>
                <p class="text-muted">Try adjusting your filters or check back later.</p>
                <a href="all_achievements.php" class="btn btn-primary">
                    <i class="fas fa-times me-2"></i>Clear Filters
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Achievement Details Modal -->
<div class="modal fade" id="achievementDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Achievement Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="achievementDetails">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewAchievementDetails(achievementId) {
    // This would typically make an API call to get detailed achievement information
    showAlert('View achievement details functionality would be implemented here', 'info');
}

function editAchievement(achievementId) {
    showAlert('Edit achievement functionality would be implemented here', 'info');
}

function deleteAchievement(achievementId) {
    if (confirm('Are you sure you want to delete this achievement? This action cannot be undone.')) {
        showAlert('Delete achievement functionality would be implemented here', 'warning');
    }
}

function exportAchievements() {
    showAlert('Export functionality would be implemented here', 'info');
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
