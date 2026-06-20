<?php
$page_title = 'Achievement Reports';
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

// Handle report generation
$report_type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'summary';
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$date_from = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : '';

// Get categories for filter
$category_stmt = $conn->prepare("SELECT DISTINCT category FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ?");
$category_stmt->bind_param("s", $faculty['department']);
$category_stmt->execute();
$categories = $category_stmt->get_result();

// Generate report data based on type
$report_data = [];
$chart_data = [];

if ($report_type === 'summary') {
    // Summary statistics
    $stats_query = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
        FROM achievements a 
        JOIN student s ON a.student_id = s.student_id 
        WHERE s.department = ?";
    
    $params = ["s", $faculty['department']];
    $query_conditions = [];
    
        
    if (!empty($date_from)) {
        $stats_query .= " AND a.date >= ?";
        $params[0] .= "s";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $stats_query .= " AND a.date <= ?";
        $params[0] .= "s";
        $params[] = $date_to;
    }
    
    $stats_stmt = $conn->prepare($stats_query);
    $stats_stmt->bind_param(...$params);
    $stats_stmt->execute();
    $report_data['summary'] = $stats_stmt->get_result()->fetch_assoc();
    
    // Category-wise distribution
    $category_query = "SELECT a.category, COUNT(*) as count, 
        SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved
        FROM achievements a 
        JOIN student s ON a.student_id = s.student_id 
        WHERE s.department = ?";
    
    $cat_params = ["s", $faculty['department']];
    if (!empty($date_from)) {
        $category_query .= " AND a.date >= ?";
        $cat_params[0] .= "s";
        $cat_params[] = $date_from;
    }
    if (!empty($date_to)) {
        $category_query .= " AND a.date <= ?";
        $cat_params[0] .= "s";
        $cat_params[] = $date_to;
    }
    
    $category_query .= " GROUP BY a.category ORDER BY count DESC";
    $cat_stmt = $conn->prepare($category_query);
    $cat_stmt->bind_param(...$cat_params);
    $cat_stmt->execute();
    $report_data['categories'] = $cat_stmt->get_result();
    
        
} elseif ($report_type === 'detailed') {
    // Detailed achievements list
    $detail_query = "SELECT a.*, s.name as student_name, s.register_number, s.year 
        FROM achievements a 
        JOIN student s ON a.student_id = s.student_id 
        WHERE s.department = ?";
    
    $detail_params = ["s", $faculty['department']];
    
        
    if (!empty($category_filter)) {
        $detail_query .= " AND a.category = ?";
        $detail_params[0] .= "s";
        $detail_params[] = $category_filter;
    }
    
    if (!empty($date_from)) {
        $detail_query .= " AND a.date >= ?";
        $detail_params[0] .= "s";
        $detail_params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $detail_query .= " AND a.date <= ?";
        $detail_params[0] .= "s";
        $detail_params[] = $date_to;
    }
    
    $detail_query .= " ORDER BY a.created_at DESC";
    $detail_stmt = $conn->prepare($detail_query);
    $detail_stmt->bind_param(...$detail_params);
    $detail_stmt->execute();
    $report_data['achievements'] = $detail_stmt->get_result();
    
} elseif ($report_type === 'performance') {
    // Student performance analysis
    $performance_query = "SELECT s.student_id, s.name, s.register_number, s.year,
        COUNT(*) as total_achievements,
        SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected
        FROM student s
        LEFT JOIN achievements a ON s.student_id = a.student_id";
    
    $perf_params = [];
    $where_conditions = ["s.department = ?"];
    $perf_params[] = $faculty['department'];
    
        
    if (!empty($date_from)) {
        $where_conditions[] = "(a.date >= ? OR a.date IS NULL)";
        $perf_params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "(a.date <= ? OR a.date IS NULL)";
        $perf_params[] = $date_to;
    }
    
    $performance_query .= " WHERE " . implode(" AND ", $where_conditions);
    $performance_query .= " GROUP BY s.student_id, s.name, s.register_number, s.year
        ORDER BY total_achievements DESC, approved DESC";
    
    $perf_stmt = $conn->prepare($performance_query);
    $types = str_repeat("s", count($perf_params));
    $perf_stmt->bind_param($types, ...$perf_params);
    $perf_stmt->execute();
    $report_data['performance'] = $perf_stmt->get_result();
}

$stmt->close();
$category_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Achievement Reports</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
            <button class="btn btn-sm btn-success" onclick="exportReport()">
                <i class="fas fa-download me-1"></i> Export
            </button>
        </div>
    </div>
</div>

<!-- Report Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Report Filters</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <select class="form-select" name="type" onchange="this.form.submit()">
                    <option value="summary" <?php echo $report_type === 'summary' ? 'selected' : ''; ?>>Summary Report</option>
                    <option value="detailed" <?php echo $report_type === 'detailed' ? 'selected' : ''; ?>>Detailed Report</option>
                    <option value="performance" <?php echo $report_type === 'performance' ? 'selected' : ''; ?>>Performance Analysis</option>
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
                <input type="date" class="form-control" name="date_from" 
                       placeholder="From date" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_to" 
                       placeholder="To date" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Report Content -->
<?php if ($report_type === 'summary'): ?>
    <!-- Summary Report -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card dashboard-card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Achievements</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $report_data['summary']['total']; ?></div>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $report_data['summary']['approved']; ?></div>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $report_data['summary']['pending']; ?></div>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $report_data['summary']['rejected']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Category Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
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
                                        <th>Approval Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($cat = $report_data['categories']->fetch_assoc()): ?>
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

<?php elseif ($report_type === 'detailed'): ?>
    <!-- Detailed Report -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Detailed Achievement Report</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Register No</th>
                            <th>Year</th>
                            <th>Achievement</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Certificate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($achievement = $report_data['achievements']->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($achievement['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($achievement['register_number']); ?></td>
                                <td><?php echo $achievement['year']; ?></td>
                                <td><?php echo htmlspecialchars($achievement['title']); ?></td>
                                <td><?php echo htmlspecialchars($achievement['category']); ?></td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
                                <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                <td>
                                    <?php if (!empty($achievement['certificate_path'])): ?>
                                        <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                           target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">No file</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'performance'): ?>
    <!-- Performance Analysis -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Student Performance Analysis</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Register No</th>
                            <th>Year</th>
                            <th>Total</th>
                            <th>Approved</th>
                            <th>Pending</th>
                            <th>Rejected</th>
                            <th>Success Rate</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $report_data['performance']->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['register_number']); ?></td>
                                <td><?php echo $student['year']; ?></td>
                                <td><?php echo $student['total_achievements']; ?></td>
                                <td><?php echo $student['approved']; ?></td>
                                <td><?php echo $student['pending']; ?></td>
                                <td><?php echo $student['rejected']; ?></td>
                                <td>
                                    <?php 
                                    $success_rate = $student['total_achievements'] > 0 ? 
                                        round(($student['approved'] / $student['total_achievements']) * 100, 1) : 0;
                                    echo $success_rate . '%';
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($student['total_achievements'] >= 5 && $success_rate >= 80) {
                                        echo '<span class="badge bg-success">Excellent</span>';
                                    } elseif ($student['total_achievements'] >= 3 && $success_rate >= 60) {
                                        echo '<span class="badge bg-info">Good</span>';
                                    } elseif ($student['total_achievements'] >= 1) {
                                        echo '<span class="badge bg-warning">Average</span>';
                                    } else {
                                        echo '<span class="badge bg-secondary">No Activity</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
<?php if ($report_type === 'summary'): ?>
    // Category Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const categoryData = <?php 
        $categories = [];
        $counts = [];
        $report_data['categories']->data_seek(0);
        while ($cat = $report_data['categories']->fetch_assoc()) {
            $categories[] = $cat['category'];
            $counts[] = $cat['count'];
        }
        echo json_encode(['labels' => $categories, 'data' => $counts]);
    ?>;
    
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: categoryData.labels,
            datasets: [{
                data: categoryData.data,
                backgroundColor: [
                    '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', 
                    '#e74a3b', '#858796', '#5a5c69', '#2e59d9'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Year Chart
    const yearCtx = document.getElementById('yearChart').getContext('2d');
    const yearData = <?php 
        $years = [];
        $counts = [];
        $approved = [];
        $report_data['years']->data_seek(0);
        while ($yr = $report_data['years']->fetch_assoc()) {
            $years[] = 'Year ' . $yr['year'];
            $counts[] = $yr['count'];
            $approved[] = $yr['approved'];
        }
        echo json_encode(['labels' => $years, 'total' => $counts, 'approved' => $approved]);
    ?>;
    
    new Chart(yearCtx, {
        type: 'bar',
        data: {
            labels: yearData.labels,
            datasets: [
                {
                    label: 'Total Achievements',
                    data: yearData.total,
                    backgroundColor: '#4e73df'
                },
                {
                    label: 'Approved',
                    data: yearData.approved,
                    backgroundColor: '#1cc88a'
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
<?php endif; ?>

function exportReport() {
    // Simple export functionality - print the page
    window.print();
}
</script>

<?php require_once '../includes/footer.php'; ?>
