<?php
$page_title = 'Reports';
require_once '../includes/header.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get report parameters
$report_type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'overview';
$department = isset($_GET['department']) ? sanitizeInput($_GET['department']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_t'] : date('Y-m-d');

// Get departments for filter
$dept_stmt = $conn->prepare("SELECT DISTINCT department FROM student ORDER BY department");
$dept_stmt->execute();
$departments = $dept_stmt->get_result();

// Generate report data based on type
$report_data = [];

switch ($report_type) {
    case 'overview':
        // Overall statistics
        $stmt = $conn->prepare("SELECT 
            COUNT(DISTINCT s.student_id) as total_students,
            COUNT(DISTINCT f.faculty_id) as total_faculty,
            COUNT(a.achievement_id) as total_achievements,
            SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_achievements,
            SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_achievements,
            SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_achievements
            FROM student s
            LEFT JOIN faculty f ON 1=1
            LEFT JOIN achievements a ON (s.student_id = a.student_id OR f.faculty_id = a.faculty_id)");
        $stmt->execute();
        $report_data['overview'] = $stmt->get_result()->fetch_assoc();
        
        // Department-wise achievements
        $stmt = $conn->prepare("SELECT s.department, COUNT(a.achievement_id) as achievement_count
            FROM student s
            LEFT JOIN achievements a ON s.student_id = a.student_id
            GROUP BY s.department
            ORDER BY achievement_count DESC");
        $stmt->execute();
        $report_data['department_achievements'] = $stmt->get_result();
        break;
        
    case 'achievements':
        // Achievement details with filters
        $query = "SELECT a.*, s.name as student_name, s.register_number, s.department, f.faculty_name
            FROM achievements a
            JOIN student s ON a.student_id = s.student_id
            LEFT JOIN faculty f ON a.faculty_id = f.faculty_id
            WHERE a.date BETWEEN ? AND ?";
        $params = [$date_from, $date_to];
        
        if (!empty($department)) {
            $query .= " AND s.department = ?";
            $params[] = $department;
        }
        
        $query .= " ORDER BY a.date DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss" . (empty($department) ? "" : "s"), ...$params);
        $stmt->execute();
        $report_data['achievements'] = $stmt->get_result();
        break;
        
    case 'students':
        // Student performance report
        $query = "SELECT s.*, 
            COUNT(a.achievement_id) as total_achievements,
            SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_count
            FROM student s
            LEFT JOIN achievements a ON s.student_id = a.student_id";
            
        if (!empty($department)) {
            $query .= " WHERE s.department = ?";
            $stmt = $conn->prepare($query . " AND s.department = ? GROUP BY s.student_id ORDER BY total_achievements DESC");
            $stmt->bind_param("s", $department);
        } else {
            $stmt = $conn->prepare($query . " GROUP BY s.student_id ORDER BY total_achievements DESC");
        }
        
        $stmt->execute();
        $report_data['students'] = $stmt->get_result();
        break;
        
    case 'faculty':
        // Faculty review statistics
        $stmt = $conn->prepare("SELECT f.*, 
            COUNT(a.achievement_id) as reviewed_count,
            SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count
            FROM faculty f
            LEFT JOIN achievements a ON f.faculty_id = a.faculty_id
            GROUP BY f.faculty_id
            ORDER BY reviewed_count DESC");
        $stmt->execute();
        $report_data['faculty'] = $stmt->get_result();
        break;
}

$stmt->close();
$dept_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">System Reports</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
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
                <label class="form-label">Report Type</label>
                <select class="form-select" name="type" onchange="this.form.submit()">
                    <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>System Overview</option>
                    <option value="achievements" <?php echo $report_type === 'achievements' ? 'selected' : ''; ?>>Achievement Details</option>
                    <option value="students" <?php echo $report_type === 'students' ? 'selected' : ''; ?>>Student Performance</option>
                    <option value="faculty" <?php echo $report_type === 'faculty' ? 'selected' : ''; ?>>Faculty Statistics</option>
                </select>
            </div>
            
            <?php if ($report_type === 'achievements' || $report_type === 'students'): ?>
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select class="form-select" name="department" onchange="this.form.submit()">
                        <option value="">All Departments</option>
                        <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($dept['department']); ?>" 
                                    <?php echo $department === $dept['department'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['department']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <?php if ($report_type === 'achievements'): ?>
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>" onchange="this.form.submit()">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>" onchange="this.form.submit()">
                </div>
            <?php endif; ?>
            
            <div class="col-md-<?php echo $report_type === 'achievements' ? '2' : ($report_type === 'students' ? '6' : '9'); ?> d-flex align-items-end">
                <button type="button" class="btn btn-primary w-100" onclick="printReport()">
                    <i class="fas fa-print me-2"></i>Print Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Report Content -->
<?php if ($report_type === 'overview'): ?>
    <div class="row">
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">System Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <h4 class="text-primary"><?php echo $report_data['overview']['total_students']; ?></h4>
                            <p class="text-muted mb-0">Total Students</p>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="text-info"><?php echo $report_data['overview']['total_faculty']; ?></h4>
                            <p class="text-muted mb-0">Total Faculty</p>
                        </div>
                        <div class="col-4">
                            <h5 class="text-success"><?php echo $report_data['overview']['approved_achievements']; ?></h5>
                            <p class="text-muted mb-0">Approved</p>
                        </div>
                        <div class="col-4">
                            <h5 class="text-warning"><?php echo $report_data['overview']['pending_achievements']; ?></h5>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                        <div class="col-4">
                            <h5 class="text-danger"><?php echo $report_data['overview']['rejected_achievements']; ?></h5>
                            <p class="text-muted mb-0">Rejected</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Department Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="deptChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Department-wise Achievement Count</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Total Achievements</th>
                            <th>Average per Student</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $dept_achievements = $report_data['department_achievements'];
                        while ($row = $dept_achievements->fetch_assoc()): 
                            // Get student count for this department
                            $db = new Database();
                            $conn = $db->getConnection();
                            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM student WHERE department = ?");
                            $stmt->bind_param("s", $row['department']);
                            $stmt->execute();
                            $student_count = $stmt->get_result()->fetch_assoc()['count'];
                            $avg = $student_count > 0 ? round($row['achievement_count'] / $student_count, 2) : 0;
                            $stmt->close();
                            $db->close();
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['department']); ?></td>
                                <td><?php echo $row['achievement_count']; ?></td>
                                <td><?php echo $avg; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'achievements'): ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Achievement Details</h6>
            <button class="btn btn-sm btn-outline-success" onclick="exportToCSV('achievementsTable', 'achievements_report.csv')">
                <i class="fas fa-download me-1"></i> Export CSV
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="achievementsTable">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Register No.</th>
                            <th>Department</th>
                            <th>Achievement</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($achievement = $report_data['achievements']->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($achievement['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($achievement['register_number']); ?></td>
                                <td><?php echo htmlspecialchars($achievement['department']); ?></td>
                                <td><?php echo htmlspecialchars($achievement['title']); ?></td>
                                <td><?php echo htmlspecialchars($achievement['category']); ?></td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
                                <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                <td><?php echo $achievement['faculty_name'] ?: 'Not reviewed'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'students'): ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Student Performance Report</h6>
            <button class="btn btn-sm btn-outline-success" onclick="exportToCSV('studentsTable', 'student_performance.csv')">
                <i class="fas fa-download me-1"></i> Export CSV
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="studentsTable">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Register No.</th>
                            <th>Department</th>
                            <th>Year</th>
                            <th>Total Achievements</th>
                            <th>Approved</th>
                            <th>Pending</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $report_data['students']->fetch_assoc()): 
                            $performance = $student['total_achievements'] >= 5 ? 'Excellent' : 
                                          ($student['total_achievements'] >= 3 ? 'Good' : 
                                          ($student['total_achievements'] >= 1 ? 'Average' : 'Needs Improvement'));
                            $performance_color = $student['total_achievements'] >= 5 ? 'success' : 
                                              ($student['total_achievements'] >= 3 ? 'info' : 
                                              ($student['total_achievements'] >= 1 ? 'warning' : 'danger'));
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['register_number']); ?></td>
                                <td><?php echo htmlspecialchars($student['department']); ?></td>
                                <td><?php echo htmlspecialchars($student['year']); ?></td>
                                <td><?php echo $student['total_achievements']; ?></td>
                                <td><?php echo $student['approved_count']; ?></td>
                                <td><?php echo $student['pending_count']; ?></td>
                                <td><span class="badge bg-<?php echo $performance_color; ?>"><?php echo $performance; ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'faculty'): ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Faculty Review Statistics</h6>
            <button class="btn btn-sm btn-outline-success" onclick="exportToCSV('facultyTable', 'faculty_statistics.csv')">
                <i class="fas fa-download me-1"></i> Export CSV
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="facultyTable">
                    <thead>
                        <tr>
                            <th>Faculty Name</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Total Reviews</th>
                            <th>Approved</th>
                            <th>Rejected</th>
                            <th>Approval Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($faculty = $report_data['faculty']->fetch_assoc()): 
                            $approval_rate = $faculty['reviewed_count'] > 0 ? 
                                round(($faculty['approved_count'] / $faculty['reviewed_count']) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($faculty['faculty_name']); ?></td>
                                <td><?php echo htmlspecialchars($faculty['department']); ?></td>
                                <td><?php echo htmlspecialchars($faculty['designation']); ?></td>
                                <td><?php echo $faculty['reviewed_count']; ?></td>
                                <td><?php echo $faculty['approved_count']; ?></td>
                                <td><?php echo $faculty['rejected_count']; ?></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: <?php echo $approval_rate; ?>%">
                                            <?php echo $approval_rate; ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
if ($report_type === 'overview') {
    // Prepare chart data
    $dept_labels = [];
    $dept_data = [];
    $report_data['department_achievements']->data_seek(0);
    while ($row = $report_data['department_achievements']->fetch_assoc()) {
        $dept_labels[] = $row['department'];
        $dept_data[] = $row['achievement_count'];
    }
    
    $additional_js = "
    <script>
        const departmentLabels = " . json_encode($dept_labels) . ";
        const departmentData = " . json_encode($dept_data) . ";
    </script>";
}
?>

<?php require_once '../includes/footer.php'; ?>
