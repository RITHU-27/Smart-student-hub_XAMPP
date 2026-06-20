<?php
$page_title = 'Manage Students';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Handle search and filter
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$department_filter = isset($_GET['department']) ? sanitizeInput($_GET['department']) : '';
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';

// Build query
$query = "SELECT s.*, u.username, u.email, u.created_at as user_created,
    COUNT(a.achievement_id) as total_achievements,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_achievements,
    SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_achievements,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_achievements
    FROM student s
    JOIN users u ON s.user_id = u.user_id
    LEFT JOIN achievements a ON s.student_id = a.student_id";
$params = [];
$where_conditions = [];

if (!empty($search)) {
    $where_conditions[] = "(s.name LIKE ? OR s.register_number LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($department_filter)) {
    $where_conditions[] = "s.department = ?";
    $params[] = $department_filter;
}

if (!empty($status_filter)) {
    if ($status_filter === 'active') {
        $where_conditions[] = "a.achievement_id IS NOT NULL";
    } elseif ($status_filter === 'inactive') {
        $where_conditions[] = "a.achievement_id IS NULL";
    }
}

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " GROUP BY s.student_id, s.name, s.register_number, s.department, s.year, s.phone_number, s.created_at, u.username, u.email, u.created_at
          ORDER BY s.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $types = str_repeat("s", count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students = $stmt->get_result();

// Get statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total_students,
    SUM(CASE WHEN department = 'Computer Science' THEN 1 ELSE 0 END) as cs_count,
    SUM(CASE WHEN department = 'Information Technology' THEN 1 ELSE 0 END) as it_count,
    SUM(CASE WHEN department = 'Electronics' THEN 1 ELSE 0 END) as ec_count,
    SUM(CASE WHEN department = 'Mechanical' THEN 1 ELSE 0 END) as mech_count,
    SUM(CASE WHEN department = 'Civil' THEN 1 ELSE 0 END) as civil_count
    FROM student");
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$stmt->close();
$stats_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Students</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="fas fa-plus me-1"></i> Add Student
            </button>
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
        <div class="card dashboard-card info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Computer Science</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['cs_count']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-laptop-code fa-2x text-gray-300"></i>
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
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Information Tech</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['it_count']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-network-wired fa-2x text-gray-300"></i>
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
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Other Departments</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['ec_count'] + $stats['mech_count'] + $stats['civil_count']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-cogs fa-2x text-gray-300"></i>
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
                       placeholder="Search by name, register number, or email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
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
                <select class="form-select" name="status">
                    <option value="">All Students</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>With Achievements</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>No Achievements</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                    </button>
                    <a href="manage_students.php" class="btn btn-secondary">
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
            <?php if (!empty($search) || !empty($department_filter) || !empty($status_filter)): ?>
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
                            <th>Department</th>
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
                                            <br><small class="text-muted"><?php echo htmlspecialchars($student['username']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['register_number']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($student['department']); ?></span>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></div>
                                        <?php if (!empty($student['phone_number'])): ?>
                                            <div><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone_number']); ?></div>
                                        <?php endif; ?>
                                    </div>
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
                                        <button class="btn btn-outline-warning" onclick="editStudent(<?php echo $student['student_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteStudent(<?php echo $student['student_id']; ?>)">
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
                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No students found</h4>
                <p class="text-muted">Try adjusting your filters or add new students.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus me-2"></i>Add Student
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addStudentForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="studentName" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="studentName" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="registerNumber" class="form-label">Register Number *</label>
                                <input type="text" class="form-control" id="registerNumber" name="register_number" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="studentEmail" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="studentEmail" name="email" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="studentUsername" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="studentUsername" name="username" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="studentDepartment" class="form-label">Department *</label>
                                <select class="form-select" id="studentDepartment" name="department" required>
                                    <option value="">Select Department</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Mechanical">Mechanical</option>
                                    <option value="Civil">Civil</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="studentYear" class="form-label">Year *</label>
                                <select class="form-select" id="studentYear" name="year" required>
                                    <option value="">Select Year</option>
                                    <option value="1">1st Year</option>
                                    <option value="2">2nd Year</option>
                                    <option value="3">3rd Year</option>
                                    <option value="4">4th Year</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="studentPhone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="studentPhone" name="phone_number">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="studentPassword" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="studentPassword" name="password" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirmPassword" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addStudent()">Add Student</button>
            </div>
        </div>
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
                department: cells[2].textContent.trim(),
                email: cells[3].querySelector('strong').nextSibling.textContent.trim(),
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
                        <tr><td><strong>Department:</strong></td><td>${studentData.department}</td></tr>
                        <tr><td><strong>Email:</strong></td><td>${studentData.email}</td></tr>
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

function editStudent(studentId) {
    // This would open an edit form with the student's current data
    showAlert('Edit functionality would be implemented here', 'info');
}

function deleteStudent(studentId) {
    if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        // This would make an API call to delete the student
        showAlert('Delete functionality would be implemented here', 'warning');
    }
}

function addStudent() {
    const form = document.getElementById('addStudentForm');
    const formData = new FormData(form);
    
    // Validate passwords match
    const password = formData.get('password');
    const confirmPassword = formData.get('confirm_password');
    
    if (password !== confirmPassword) {
        showAlert('Passwords do not match', 'danger');
        return;
    }
    
    // This would make an API call to add the student
    showAlert('Add student functionality would be implemented here', 'info');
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
