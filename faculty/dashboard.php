<?php
$page_title = 'Faculty Dashboard';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get faculty information
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get faculty details
$stmt = $conn->prepare("SELECT f.* FROM faculty f WHERE f.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$faculty = $stmt->get_result()->fetch_assoc();

// Get achievement statistics for faculty department
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ?");
$stmt->bind_param("s", $faculty['department']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get pending achievements count
$stmt = $conn->prepare("SELECT COUNT(*) as pending_count FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? AND a.status = 'Pending'");
$stmt->bind_param("s", $faculty['department']);
$stmt->execute();
$pending_count = $stmt->get_result()->fetch_assoc()['pending_count'];

// Get recent achievements from department
$stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number 
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? 
    ORDER BY a.created_at DESC LIMIT 5");
$stmt->bind_param("s", $faculty['department']);
$stmt->execute();
$recent_achievements = $stmt->get_result();

// Get department statistics
$stmt = $conn->prepare("SELECT COUNT(*) as student_count FROM student WHERE department = ?");
$stmt->bind_param("s", $faculty['department']);
$stmt->execute();
$student_count = $stmt->get_result()->fetch_assoc()['student_count'];

// Get category-wise statistics for charts
$category_stmt = $conn->prepare("SELECT a.category, COUNT(*) as count,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? 
    GROUP BY a.category 
    ORDER BY count DESC 
    LIMIT 6");
$category_stmt->bind_param("s", $faculty['department']);
$category_stmt->execute();
$category_stats = $category_stmt->get_result();

// Get monthly trends for the last 6 months
$monthly_stmt = $conn->prepare("SELECT 
    DATE_FORMAT(a.created_at, '%Y-%m') as month,
    COUNT(*) as total,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? AND a.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(a.created_at, '%Y-%m')
    ORDER BY month");
$monthly_stmt->bind_param("s", $faculty['department']);
$monthly_stmt->execute();
$monthly_stats = $monthly_stmt->get_result();

// Get top performing students
$top_students_stmt = $conn->prepare("SELECT s.name, s.register_number,
    COUNT(*) as total_achievements,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved
    FROM student s
    JOIN achievements a ON s.student_id = a.student_id
    WHERE s.department = ? AND a.status = 'Approved'
    GROUP BY s.student_id, s.name, s.register_number
    ORDER BY approved DESC, total_achievements DESC
    LIMIT 5");
$top_students_stmt->bind_param("s", $faculty['department']);
$top_students_stmt->execute();
$top_students = $top_students_stmt->get_result();

$stmt->close();
$category_stmt->close();
$monthly_stmt->close();
$top_students_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Welcome, <?php echo htmlspecialchars($faculty['faculty_name']); ?>!</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="pending_achievements.php" class="btn btn-sm btn-warning">
                <i class="fas fa-clock me-1"></i> Pending Approvals (<?php echo $pending_count; ?>)
            </a>
        </div>
    </div>
</div>

<!-- Dashboard Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card dashboard-card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Achievements
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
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
                            Pending Review
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pending']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                            Approved
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['approved']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                            Department Students
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $student_count; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Status Chart -->
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Achievement Status</h6>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 250px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Category Distribution -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Category Distribution</h6>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 250px;">
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="mt-3">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Total</th>
                                    <th>Approved</th>
                                    <th>Rate</th>
                                </tr>
                            <tbody>
                                <?php while ($cat = $category_stats->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cat['category']); ?></td>
                                        <td><?php echo $cat['count']; ?></td>
                                        <td><?php echo $cat['approved']; ?></td>
                                        <td>
                                            <?php 
                                            $rate = $cat['count'] > 0 ? round(($cat['approved'] / $cat['count']) * 100, 1) : 0;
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
    </div>
</div>

<div class="row">
    <!-- Monthly Trends -->
    <div class="col-lg-12">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">6-Month Achievement Trends</h6>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 300px;">
                    <canvas id="monthlyTrendsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Achievements -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Recent Department Achievements</h6>
                <a href="all_achievements.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recent_achievements->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Achievement</th>
                                    <th>Category</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($achievement = $recent_achievements->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($achievement['student_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($achievement['register_number']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($achievement['title']); ?></td>
                                        <td><?php echo htmlspecialchars($achievement['category']); ?></td>
                                        <td><?php echo formatDate($achievement['date']); ?></td>
                                        <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                        <td>
                                            <?php if ($achievement['status'] === 'Pending'): ?>
                                                <a href="review_achievement.php?id=<?php echo $achievement['achievement_id']; ?>" 
                                                   class="btn btn-sm btn-primary">Review</a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary" disabled>Reviewed</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-trophy fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No achievements found in your department.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Profile Summary -->
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Profile Summary</h6>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <img src="https://picsum.photos/seed/faculty<?php echo $faculty['faculty_id']; ?>/150/150.jpg" 
                         class="rounded-circle" alt="Profile" width="100" height="100">
                </div>
                <h6 class="text-center"><?php echo htmlspecialchars($faculty['faculty_name']); ?></h6>
                <p class="text-muted text-center mb-3"><?php echo htmlspecialchars($faculty['designation']); ?></p>
                
                <div class="row mb-2">
                    <div class="col-6"><strong>Department:</strong></div>
                    <div class="col-6"><?php echo htmlspecialchars($faculty['department']); ?></div>
                </div>
                
                <div class="mt-3">
                    <a href="profile.php" class="btn btn-sm btn-outline-primary w-100">Edit Profile</a>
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
                    <a href="pending_achievements.php" class="btn btn-warning">
                        <i class="fas fa-clock me-2"></i>Review Pending (<?php echo $pending_count; ?>)
                    </a>
                    <a href="all_achievements.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>All Achievements
                    </a>
                    <a href="reports.php" class="btn btn-outline-primary">
                        <i class="fas fa-chart-bar me-2"></i>Generate Reports
                    </a>
                </div>
            </div>
        </div>

        
        <!-- Top Performing Students -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Top Performing Students</h6>
            </div>
            <div class="card-body">
                <?php if ($top_students->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($student = $top_students->fetch_assoc()): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($student['name']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($student['register_number']); ?>
                                    </small>
                                </div>
                                <div class="text-center">
                                    <div class="h5 mb-0 text-success"><?php echo $student['approved']; ?></div>
                                    <small class="text-muted">Approved</small>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No approved achievements yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Prepare data for charts
$category_labels = [];
$category_data = [];
$category_stats->data_seek(0);
while ($cat = $category_stats->fetch_assoc()) {
    $category_labels[] = $cat['category'];
    $category_data[] = $cat['count'];
}

$monthly_labels = [];
$monthly_total = [];
$monthly_approved = [];
$monthly_pending = [];
$monthly_rejected = [];
$monthly_stats->data_seek(0);
while ($month = $monthly_stats->fetch_assoc()) {
    $monthly_labels[] = date('M Y', strtotime($month['month'] . '-01'));
    $monthly_total[] = $month['total'];
    $monthly_approved[] = $month['approved'];
    $monthly_pending[] = $month['pending'];
    $monthly_rejected[] = $month['rejected'];
}

$additional_js = "
<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>
<script>
    // Chart data from PHP
    const pendingCount = " . $stats['pending'] . ";
    const approvedCount = " . $stats['approved'] . ";
    const rejectedCount = " . $stats['rejected'] . ";
    
    // Category chart data
    const categoryLabels = " . json_encode($category_labels) . ";
    const categoryData = " . json_encode($category_data) . ";
    
    // Monthly trends data
    const monthlyLabels = " . json_encode($monthly_labels) . ";
    const monthlyTotal = " . json_encode($monthly_total) . ";
    const monthlyApproved = " . json_encode($monthly_approved) . ";
    const monthlyPending = " . json_encode($monthly_pending) . ";
    const monthlyRejected = " . json_encode($monthly_rejected) . ";
    
    // Status Chart (Doughnut)
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending', 'Rejected'],
            datasets: [{
                data: [approvedCount, pendingCount, rejectedCount],
                backgroundColor: ['#1cc88a', '#f6c23e', '#e74a3b'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Category Chart (Bar)
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: categoryLabels,
            datasets: [{
                label: 'Achievements',
                data: categoryData,
                backgroundColor: '#4e73df',
                borderColor: '#4e73df',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
    
    // Monthly Trends Chart (Line)
    const trendsCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
    new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: monthlyLabels,
            datasets: [
                {
                    label: 'Total',
                    data: monthlyTotal,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Approved',
                    data: monthlyApproved,
                    borderColor: '#1cc88a',
                    backgroundColor: 'rgba(28, 200, 138, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Pending',
                    data: monthlyPending,
                    borderColor: '#f6c23e',
                    backgroundColor: 'rgba(246, 194, 62, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Rejected',
                    data: monthlyRejected,
                    borderColor: '#e74a3b',
                    backgroundColor: 'rgba(231, 74, 59, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
</script>";
?>

<?php require_once '../includes/footer.php'; ?>
