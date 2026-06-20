<?php
$page_title = 'Department Students';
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

// Handle search and filter
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$achievement_filter = isset($_GET['achievement_filter']) ? sanitizeInput($_GET['achievement_filter']) : '';

// Build query
$query = "SELECT s.*, 
    COUNT(a.achievement_id) as total_achievements,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_achievements,
    SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_achievements,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_achievements
    FROM student s
    LEFT JOIN achievements a ON s.student_id = a.student_id
    WHERE s.department = ?";
$params = ["s", $faculty['department']];

if (!empty($search)) {
    $query .= " AND (s.name LIKE ? OR s.register_number LIKE ?)";
    $params[0] .= "ss";
    $params[] = "%$search%";
    $params[] = "%$search%";
}


$query .= " GROUP BY s.student_id, s.name, s.register_number, s.department, s.year, s.phone_number, s.created_at";

if (!empty($achievement_filter)) {
    if ($achievement_filter === 'active') {
        $query .= " HAVING total_achievements > 0";
    } elseif ($achievement_filter === 'pending') {
        $query .= " HAVING pending_achievements > 0";
    } elseif ($achievement_filter === 'no_activity') {
        $query .= " HAVING total_achievements = 0";
    }
}

$query .= " ORDER BY s.name";

$stmt = $conn->prepare($query);
$stmt->bind_param(...$params);
$stmt->execute();
$students = $stmt->get_result();

// Get department statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total_students,
    SUM(CASE WHEN year = 1 THEN 1 ELSE 0 END) as year1_count,
    SUM(CASE WHEN year = 2 THEN 1 ELSE 0 END) as year2_count,
    SUM(CASE WHEN year = 3 THEN 1 ELSE 0 END) as year3_count,
    SUM(CASE WHEN year = 4 THEN 1 ELSE 0 END) as year4_count
    FROM student WHERE department = ?");
$stats_stmt->bind_param("s", $faculty['department']);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get achievement statistics
$achievement_stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total_achievements,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ?");
$achievement_stats_stmt->bind_param("s", $faculty['department']);
$achievement_stats_stmt->execute();
$achievement_stats = $achievement_stats_stmt->get_result()->fetch_assoc();

$stmt->close();
$stats_stmt->close();
$achievement_stats_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Department Students</h1>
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
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Students</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_students']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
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
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active Students</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php 
                            $active_count = $stats['total_students'] - 
                                ($stats['year1_count'] + $stats['year2_count'] + $stats['year3_count'] + $stats['year4_count'] - 
                                 min($stats['year1_count'], $stats['year2_count'], $stats['year3_count'], $stats['year4_count']));
                            echo $stats['total_students'];
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Achievements</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $achievement_stats['total_achievements']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-trophy fa-2x text-gray-300"></i>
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
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Reviews</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $achievement_stats['pending']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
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
            <div class="col-md-4">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search by name or register number..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="achievement_filter">
                    <option value="">All Students</option>
                    <option value="active" <?php echo $achievement_filter === 'active' ? 'selected' : ''; ?>>With Achievements</option>
                    <option value="pending" <?php echo $achievement_filter === 'pending' ? 'selected' : ''; ?>>With Pending</option>
                    <option value="no_activity" <?php echo $achievement_filter === 'no_activity' ? 'selected' : ''; ?>>No Activity</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                    </button>
                    <a href="students.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Students Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            Students List 
            <?php if (!empty($search) || !empty($year_filter) || !empty($achievement_filter)): ?>
                <small class="text-muted">(Filtered)</small>
            <?php endif; ?>
        </h6>
        <div class="text-muted">
            <i class="fas fa-users me-1"></i> 
            <span id="studentCount"><?php echo $students->num_rows; ?></span> students
        </div>
    </div>
    <div class="card-body">
        <?php if ($students->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Student Details</th>
                            <th>Register Number</th>
                            <th>Year</th>
                            <th>Contact</th>
                            <th>Achievements</th>
                            <th>Performance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="https://picsum.photos/seed/student<?php echo $student['student_id']; ?>/40/40.jpg" 
                                             class="rounded-circle me-3" alt="Student" width="40" height="40">
                                        <div>
                                            <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($student['department']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['register_number']); ?></td>
                                <td>
                                    <span class="badge bg-info">Year <?php echo $student['year']; ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($student['phone_number'])): ?>
                                        <small><?php echo htmlspecialchars($student['phone_number']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><strong>Total:</strong> <?php echo $student['total_achievements']; ?></div>
                                        <div class="text-success">Approved: <?php echo $student['approved_achievements']; ?></div>
                                        <div class="text-warning">Pending: <?php echo $student['pending_achievements']; ?></div>
                                        <div class="text-danger">Rejected: <?php echo $student['rejected_achievements']; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $success_rate = $student['total_achievements'] > 0 ? 
                                        round(($student['approved_achievements'] / $student['total_achievements']) * 100, 1) : 0;
                                    ?>
                                    <div class="text-center">
                                        <div class="h6 mb-1"><?php echo $success_rate; ?>%</div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo $success_rate; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-primary" onclick="viewStudentDetails(<?php echo $student['student_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <a href="all_achievements.php?search=<?php echo urlencode($student['register_number']); ?>" 
                                           class="btn btn-outline-primary">
                                            <i class="fas fa-trophy"></i>
                                        </a>
                                        <?php if ($student['pending_achievements'] > 0): ?>
                                            <a href="pending_achievements.php?search=<?php echo urlencode($student['register_number']); ?>" 
                                               class="btn btn-warning">
                                                <i class="fas fa-clock"></i>
                                            </a>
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
                <h4 class="text-muted">No students found</h4>
                <p class="text-muted">Try adjusting your filters or search criteria.</p>
                <a href="students.php" class="btn btn-primary">
                    <i class="fas fa-times me-2"></i>Clear Filters
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Student Details Modal -->
<div class="modal fade" id="studentDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="studentDetails">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewStudentDetails(studentId) {
    // This would typically make an API call to get detailed student information
    // For now, we'll show a basic modal with the information we have
    const modal = new bootstrap.Modal(document.getElementById('studentDetailsModal'));
    
    // Find the student data from the table (in a real app, this would come from an API)
    const rows = document.querySelectorAll('tbody tr');
    let studentData = null;
    
    rows.forEach(row => {
        const button = row.querySelector(`button[onclick="viewStudentDetails(${studentId})"]`);
        if (button) {
            const cells = row.querySelectorAll('td');
            studentData = {
                name: cells[0].querySelector('strong').textContent,
                registerNumber: cells[1].textContent,
                year: cells[2].textContent,
                contact: cells[3].textContent.trim(),
                achievements: cells[4].innerHTML,
                performance: cells[5].innerHTML
            };
        }
    });
    
    if (studentData) {
        document.getElementById('studentDetails').innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Personal Information</h6>
                    <table class="table table-sm">
                        <tr><td><strong>Name:</strong></td><td>${studentData.name}</td></tr>
                        <tr><td><strong>Register Number:</strong></td><td>${studentData.registerNumber}</td></tr>
                        <tr><td><strong>Year:</strong></td><td>${studentData.year}</td></tr>
                        <tr><td><strong>Contact:</strong></td><td>${studentData.contact}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Achievement Summary</h6>
                    <div>${studentData.achievements}</div>
                    <hr>
                    <h6>Performance</h6>
                    <div>${studentData.performance}</div>
                </div>
            </div>
        `;
        modal.show();
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
