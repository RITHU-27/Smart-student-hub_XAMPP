<?php
$page_title = 'Student Dashboard';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get student information
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get student details
$stmt = $conn->prepare("SELECT s.* FROM student s WHERE s.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Check if student data exists
if (!$student) {
    die("Student data not found. Please contact administrator.");
}

// Get achievement statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements WHERE student_id = ?");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get category-wise statistics
$category_stmt = $conn->prepare("SELECT category, COUNT(*) as count,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved
    FROM achievements WHERE student_id = ? 
    GROUP BY category ORDER BY count DESC LIMIT 5");
$category_stmt->bind_param("i", $student['student_id']);
$category_stmt->execute();
$category_stats = $category_stmt->get_result();

// Get monthly achievement trends
$monthly_stmt = $conn->prepare("SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved
    FROM achievements WHERE student_id = ? AND created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month");
$monthly_stmt->bind_param("i", $student['student_id']);
$monthly_stmt->execute();
$monthly_stats = $monthly_stmt->get_result();

// Get recent achievements
$stmt = $conn->prepare("SELECT * FROM achievements WHERE student_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$recent_achievements = $stmt->get_result();

// Get top performing students in same department
$top_students_stmt = $conn->prepare("SELECT s.name, COUNT(*) as total_achievements,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved
    FROM student s
    JOIN achievements a ON s.student_id = a.student_id
    WHERE s.department = ? AND s.student_id != ? AND a.status = 'Approved'
    GROUP BY s.student_id, s.name
    ORDER BY approved DESC, total_achievements DESC
    LIMIT 5");
$top_students_stmt->bind_param("si", $student['department'], $student['student_id']);
$top_students_stmt->execute();
$top_students = $top_students_stmt->get_result();

$stmt->close();
$category_stmt->close();
$monthly_stmt->close();
$top_students_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Welcome, <?php echo htmlspecialchars($student['name'] ?? 'Student'); ?>!</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="add_achievement.php" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i> Add Achievement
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
        <div class="card dashboard-card warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Pending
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
        <div class="card dashboard-card danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Rejected
                        </div>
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

<!-- Analytics Section -->
<div class="row mb-4">
    <!-- Category Distribution -->
    <div class="col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Achievement Categories</h6>
            </div>
            <div class="card-body">
                <?php if ($category_stats->num_rows > 0): ?>
                    <div class="chart-container" style="height: 200px;">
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
                                        <th>Success Rate</th>
                                    </tr>
                                </thead>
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
                <?php else: ?>
                    <div class="text-center py-3">
                        <i class="fas fa-chart-pie fa-3x text-muted mb-2"></i>
                        <p class="text-muted">No category data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Performance Progress -->
    <div class="col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Your Performance</h6>
            </div>
            <div class="card-body">
                <?php
                $success_rate = $stats['total'] > 0 ? round(($stats['approved'] / $stats['total']) * 100, 1) : 0;
                ?>
                <div class="text-center mb-4">
                    <div class="h2 text-primary"><?php echo $success_rate; ?>%</div>
                    <p class="text-muted">Success Rate</p>
                </div>
                
                <div class="row text-center mb-4">
                    <div class="col-4">
                        <div class="h4 text-success"><?php echo $stats['approved']; ?></div>
                        <small class="text-muted">Approved</small>
                    </div>
                    <div class="col-4">
                        <div class="h4 text-warning"><?php echo $stats['pending']; ?></div>
                        <small class="text-muted">Pending</small>
                    </div>
                    <div class="col-4">
                        <div class="h4 text-danger"><?php echo $stats['rejected']; ?></div>
                        <small class="text-muted">Rejected</small>
                    </div>
                </div>
                
                <div class="progress" style="height: 25px;">
                    <div class="progress-bar bg-success" style="width: <?php echo $stats['total'] > 0 ? ($stats['approved'] / $stats['total']) * 100 : 0; ?>%">
                        Approved
                    </div>
                    <div class="progress-bar bg-warning" style="width: <?php echo $stats['total'] > 0 ? ($stats['pending'] / $stats['total']) * 100 : 0; ?>%">
                        Pending
                    </div>
                    <div class="progress-bar bg-danger" style="width: <?php echo $stats['total'] > 0 ? ($stats['rejected'] / $stats['total']) * 100 : 0; ?>%">
                        Rejected
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Trends and Top Students -->
<div class="row mb-4">
    <!-- Monthly Trends -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">6-Month Achievement Trends</h6>
            </div>
            <div class="card-body">
                <?php if ($monthly_stats->num_rows > 0): ?>
                    <div class="chart-container" style="height: 250px;">
                        <canvas id="trendsChart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center py-3">
                        <i class="fas fa-chart-line fa-3x text-muted mb-2"></i>
                        <p class="text-muted">No trend data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Top Students -->
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Top Students in <?php echo htmlspecialchars($student['department']); ?></h6>
            </div>
            <div class="card-body">
                <?php if ($top_students->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($top_student = $top_students->fetch_assoc()): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($top_student['name']); ?></h6>
                                    <small class="text-muted"><?php echo $top_student['approved']; ?> approved</small>
                                </div>
                                <div class="text-center">
                                    <div class="h5 mb-0 text-primary"><?php echo $top_student['total_achievements']; ?></div>
                                    <small class="text-muted">Total</small>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-3">
                        <i class="fas fa-trophy fa-3x text-muted mb-2"></i>
                        <p class="text-muted">No other students with achievements yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Achievements -->
<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Recent Achievements</h6>
                <a href="my_achievements.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recent_achievements->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($achievement = $recent_achievements->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($achievement['title']); ?></td>
                                        <td><?php echo htmlspecialchars($achievement['category']); ?></td>
                                        <td><?php echo formatDate($achievement['date']); ?></td>
                                        <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-trophy fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No achievements added yet.</p>
                        <a href="add_achievement.php" class="btn btn-primary">Add Your First Achievement</a>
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
                    <img src="https://picsum.photos/seed/student<?php echo $student['student_id']; ?>/150/150.jpg" 
                         class="rounded-circle" alt="Profile" width="100" height="100">
                </div>
                <h6 class="text-center"><?php echo htmlspecialchars($student['name']); ?></h6>
                <p class="text-muted text-center mb-3"><?php echo htmlspecialchars($student['register_number']); ?></p>
                
                <div class="row mb-2">
                    <div class="col-6"><strong>Department:</strong></div>
                    <div class="col-6"><?php echo htmlspecialchars($student['department']); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-6"><strong>Year:</strong></div>
                    <div class="col-6"><?php echo htmlspecialchars($student['year']); ?></div>
                </div>
                <div class="row">
                    <div class="col-6"><strong>Phone:</strong></div>
                    <div class="col-6"><?php echo htmlspecialchars($student['phone_number']); ?></div>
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
                    <a href="add_achievement.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Achievement
                    </a>
                    <a href="my_achievements.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>View All Achievements
                    </a>
                    <a href="certificates.php" class="btn btn-outline-primary">
                        <i class="fas fa-certificate me-2"></i>Upload Certificates
                    </a>
                </div>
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
$monthly_stats->data_seek(0);
while ($month = $monthly_stats->fetch_assoc()) {
    $monthly_labels[] = date('M Y', strtotime($month['month'] . '-01'));
    $monthly_total[] = $month['total'];
    $monthly_approved[] = $month['approved'];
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
    
    // Category Chart (Doughnut)
    if (categoryLabels.length > 0) {
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryLabels,
                datasets: [{
                    data: categoryData,
                    backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'],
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
    }
    
    // Monthly Trends Chart (Line)
    if (monthlyLabels.length > 0) {
        const trendsCtx = document.getElementById('trendsChart').getContext('2d');
        new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: monthlyLabels,
                datasets: [
                    {
                        label: 'Total Achievements',
                        data: monthlyTotal,
                        borderColor: '#4e73df',
                        backgroundColor: 'rgba(78, 115, 223, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Approved Achievements',
                        data: monthlyApproved,
                        borderColor: '#1cc88a',
                        backgroundColor: 'rgba(28, 200, 138, 0.1)',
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
    }
</script>";
?>

<?php require_once '../includes/footer.php'; ?>
