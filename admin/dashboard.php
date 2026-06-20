<?php
$page_title = 'Admin Dashboard';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get admin information
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get admin details
$stmt = $conn->prepare("SELECT a.* FROM admin a WHERE a.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

// Get system statistics
$stats = [];

// Total users by role
$stmt = $conn->prepare("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$stmt->execute();
$role_stats = $stmt->get_result();
while ($row = $role_stats->fetch_assoc()) {
    $stats['users'][$row['role']] = $row['count'];
}

// Achievement statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements");
$stmt->execute();
$achievement_stats = $stmt->get_result()->fetch_assoc();
$stats['achievements'] = $achievement_stats;

// Department statistics
$stmt = $conn->prepare("SELECT s.department, COUNT(*) as student_count 
    FROM student s GROUP BY s.department ORDER BY student_count DESC LIMIT 5");
$stmt->execute();
$dept_stats = $stmt->get_result();

// Recent achievements
$stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number, f.faculty_name 
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    LEFT JOIN faculty f ON a.faculty_id = f.faculty_id 
    ORDER BY a.created_at DESC LIMIT 5");
$stmt->execute();
$recent_achievements = $stmt->get_result();

// Monthly achievement trends
$stmt = $conn->prepare("SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as count,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
    ORDER BY month");
$stmt->execute();
$monthly_trends = $stmt->get_result();

// Category-wise achievement statistics
$category_stmt = $conn->prepare("SELECT 
    category, COUNT(*) as count,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved
    FROM achievements 
    GROUP BY category 
    ORDER BY count DESC LIMIT 6");
$category_stmt->execute();
$category_stats = $category_stmt->get_result();

// Faculty performance statistics
$faculty_stmt = $conn->prepare("SELECT 
    f.faculty_name, f.department,
    COUNT(*) as total_reviews,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM faculty f
    LEFT JOIN achievements a ON f.faculty_id = a.faculty_id
    GROUP BY f.faculty_id, f.faculty_name, f.department
    ORDER BY total_reviews DESC LIMIT 5");
$faculty_stmt->execute();
$faculty_stats = $faculty_stmt->get_result();

// Recent system activity
$activity_stmt = $conn->prepare("SELECT 
    'achievement' as activity_type, a.title as details, a.created_at, s.name as user_name
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    UNION ALL
    SELECT 'user_registration' as activity_type, CONCAT('New ', u.role, ' registered') as details, u.created_at, u.username as user_name
    FROM users u 
    WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY created_at DESC LIMIT 10");
$activity_stmt->execute();
$recent_activity = $activity_stmt->get_result();

// System health metrics
$health_stmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_users,
    (SELECT COUNT(*) FROM achievements WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_achievements,
    (SELECT COUNT(*) FROM achievements WHERE status = 'Pending') as pending_reviews,
    (SELECT COUNT(*) FROM users) as total_users");
$health_stmt->execute();
$health_metrics = $health_stmt->get_result()->fetch_assoc();

$stmt->close();
$category_stmt->close();
$faculty_stmt->close();
$activity_stmt->close();
$health_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Welcome, <?php echo htmlspecialchars($admin['admin_name']); ?>!</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="reports.php" class="btn btn-sm btn-primary">
                <i class="fas fa-chart-bar me-1"></i> Generate Reports
            </a>
        </div>
    </div>
</div>

<!-- System Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card dashboard-card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Students
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo isset($stats['users']['student']) ? $stats['users']['student'] : 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card dashboard-card info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Total Faculty
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo isset($stats['users']['faculty']) ? $stats['users']['faculty'] : 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card dashboard-card success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Total Achievements
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['achievements']['total']; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-trophy fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card dashboard-card warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Pending Reviews
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['achievements']['pending']; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Charts Row -->
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Achievement Status Overview</h6>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Monthly Achievement Trends</h6>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="trendsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="col-xl-4 col-lg-5">
        <!-- Department Distribution -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Top Departments</h6>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="deptChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Recent Activities</h6>
                <a href="all_achievements.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recent_achievements->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($achievement = $recent_achievements->fetch_assoc()): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($achievement['title']); ?></h6>
                                        <p class="mb-1 small text-muted">
                                            by <?php echo htmlspecialchars($achievement['student_name']); ?>
                                        </p>
                                        <small class="text-muted">
                                            <?php echo formatDate($achievement['created_at']); ?>
                                        </small>
                                    </div>
                                    <div class="ms-2">
                                        <?php echo getStatusBadge($achievement['status']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No recent activities</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="manage_users.php" class="btn btn-primary">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </a>
                    <a href="manage_students.php" class="btn btn-outline-primary">
                        <i class="fas fa-user-graduate me-2"></i>Manage Students
                    </a>
                    <a href="manage_faculty.php" class="btn btn-outline-primary">
                        <i class="fas fa-chalkboard-teacher me-2"></i>Manage Faculty
                    </a>
                    <a href="all_achievements.php" class="btn btn-outline-primary">
                        <i class="fas fa-trophy me-2"></i>All Achievements
                    </a>
                    <a href="reports.php" class="btn btn-outline-success">
                        <i class="fas fa-chart-bar me-2"></i>Generate Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Prepare chart data
$monthly_labels = [];
$monthly_data = [];
while ($row = $monthly_trends->fetch_assoc()) {
    $monthly_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $monthly_data[] = $row['count'];
}

$dept_labels = [];
$dept_data = [];
$dept_stats->data_seek(0);
while ($row = $dept_stats->fetch_assoc()) {
    $dept_labels[] = $row['department'];
    $dept_data[] = $row['student_count'];
}

$additional_js = "
<script>
    // Chart data from PHP
    const pendingCount = " . $stats['achievements']['pending'] . ";
    const approvedCount = " . $stats['achievements']['approved'] . ";
    const rejectedCount = " . $stats['achievements']['rejected'] . ";
    const monthlyLabels = " . json_encode($monthly_labels) . ";
    const monthlyData = " . json_encode($monthly_data) . ";
    const departmentLabels = " . json_encode($dept_labels) . ";
    const departmentData = " . json_encode($dept_data) . ";
</script>";
?>

<?php require_once '../includes/footer.php'; ?>
