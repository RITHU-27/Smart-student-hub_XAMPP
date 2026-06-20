<?php
$page_title = 'Manage Faculty';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Handle search and filter
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$department_filter = isset($_GET['department']) ? sanitizeInput($_GET['department']) : '';

// Build query
$query = "SELECT f.*, u.username, u.email, u.created_at as user_created,
    COUNT(a.achievement_id) as total_reviews,
    SUM(CASE WHEN a.status = 'Approved' THEN 1 ELSE 0 END) as approved_reviews,
    SUM(CASE WHEN a.status = 'Rejected' THEN 1 ELSE 0 END) as rejected_reviews,
    SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) as pending_reviews
    FROM faculty f
    JOIN users u ON f.user_id = u.user_id
    LEFT JOIN achievements a ON f.faculty_id = a.faculty_id";
$params = [];
$where_conditions = [];

if (!empty($search)) {
    $where_conditions[] = "(f.faculty_name LIKE ? OR u.email LIKE ? OR f.designation LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($department_filter)) {
    $where_conditions[] = "f.department = ?";
    $params[] = $department_filter;
}

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " GROUP BY f.faculty_id 
          ORDER BY f.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $types = str_repeat("s", count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$faculty = $stmt->get_result();

// Get statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total_faculty,
    SUM(CASE WHEN department = 'Computer Science' THEN 1 ELSE 0 END) as cs_count,
    SUM(CASE WHEN department = 'Information Technology' THEN 1 ELSE 0 END) as it_count,
    SUM(CASE WHEN department = 'Electronics' THEN 1 ELSE 0 END) as ec_count,
    SUM(CASE WHEN department = 'Mechanical' THEN 1 ELSE 0 END) as mech_count,
    SUM(CASE WHEN department = 'Civil' THEN 1 ELSE 0 END) as civil_count
    FROM faculty");
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$stmt->close();
$stats_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Faculty</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
                <i class="fas fa-plus me-1"></i> Add Faculty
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
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Faculty</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_faculty']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i>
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
            <div class="col-md-6">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search by name, email, or designation..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
                <select class="form-select" name="department">
                    <option value="">All Departments</option>
                    <option value="Computer Science" <?php echo $department_filter === 'Computer Science' ? 'selected' : ''; ?>>Computer Science</option>
                    <option value="Information Technology" <?php echo $department_filter === 'Information Technology' ? 'selected' : ''; ?>>Information Technology</option>
                    <option value="Electronics" <?php echo $department_filter === 'Electronics' ? 'selected' : ''; ?>>Electronics</option>
                    <option value="Mechanical" <?php echo $department_filter === 'Mechanical' ? 'selected' : ''; ?>>Mechanical</option>
                    <option value="Civil" <?php echo $department_filter === 'Civil' ? 'selected' : ''; ?>>Civil</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                    </button>
                    <a href="manage_faculty.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Faculty Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            Faculty List 
            <?php if (!empty($search) || !empty($department_filter)): ?>
                <small class="text-muted">(Filtered)</small>
            <?php endif; ?>
        </h6>
        <div class="text-muted">
            <i class="fas fa-chalkboard-teacher me-1"></i> 
            <span id="facultyCount"><?php echo $faculty->num_rows; ?></span> faculty members
        </div>
    </div>
    <div class="card-body">
        <?php if ($faculty->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Faculty Details</th>
                            <th>Designation</th>
                            <th>Department</th>
                            <th>Contact</th>
                            <th>Review Statistics</th>
                            <th>Performance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($member = $faculty->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="https://picsum.photos/seed/faculty<?php echo $member['faculty_id']; ?>/40/40.jpg" 
                                             class="rounded-circle me-3" alt="Faculty" width="40" height="40">
                                        <div>
                                            <strong><?php echo htmlspecialchars($member['faculty_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($member['username']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($member['designation']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($member['department']); ?></span>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><strong>Email:</strong> <?php echo htmlspecialchars($member['email']); ?></div>
                                        <?php if (!empty($member['phone_number'])): ?>
                                            <div><strong>Phone:</strong> <?php echo htmlspecialchars($member['phone_number']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><strong>Total:</strong> <?php echo $member['total_reviews']; ?></div>
                                        <div class="text-success">Approved: <?php echo $member['approved_reviews']; ?></div>
                                        <div class="text-warning">Pending: <?php echo $member['pending_reviews']; ?></div>
                                        <div class="text-danger">Rejected: <?php echo $member['rejected_reviews']; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $review_rate = $member['total_reviews'] > 0 ? 
                                        round(($member['approved_reviews'] + $member['rejected_reviews']) / $member['total_reviews'] * 100, 1) : 0;
                                    ?>
                                    <div class="text-center">
                                        <div class="h6 mb-1"><?php echo $review_rate; ?>%</div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: <?php echo $review_rate; ?>%"></div>
                                        </div>
                                        <small class="text-muted">Review Rate</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-primary" onclick="viewFacultyDetails(<?php echo $member['faculty_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-warning" onclick="editFaculty(<?php echo $member['faculty_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteFaculty(<?php echo $member['faculty_id']; ?>)">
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
                <i class="fas fa-chalkboard-teacher fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No faculty found</h4>
                <p class="text-muted">Try adjusting your filters or add new faculty members.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
                    <i class="fas fa-plus me-2"></i>Add Faculty
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Faculty Modal -->
<div class="modal fade" id="addFacultyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Faculty</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addFacultyForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyName" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="facultyName" name="faculty_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyDesignation" class="form-label">Designation *</label>
                                <input type="text" class="form-control" id="facultyDesignation" name="designation" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyEmail" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="facultyEmail" name="email" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyUsername" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="facultyUsername" name="username" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyDepartment" class="form-label">Department *</label>
                                <select class="form-select" id="facultyDepartment" name="department" required>
                                    <option value="">Select Department</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Mechanical">Mechanical</option>
                                    <option value="Civil">Civil</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyPhone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="facultyPhone" name="phone_number">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="facultyPassword" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="facultyPassword" name="password" required>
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
                <button type="button" class="btn btn-primary" onclick="addFaculty()">Add Faculty</button>
            </div>
        </div>
    </div>
</div>

<!-- Faculty Details Modal -->
<div class="modal fade" id="facultyDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Faculty Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="facultyDetails">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewFacultyDetails(facultyId) {
    const modal = new bootstrap.Modal(document.getElementById('facultyDetailsModal'));
    
    // Find the faculty data from the table
    const rows = document.querySelectorAll('tbody tr');
    let facultyData = null;
    
    rows.forEach(row => {
        const button = row.querySelector(`button[onclick="viewFacultyDetails(${facultyId})"]`);
        if (button) {
            const cells = row.querySelectorAll('td');
            facultyData = {
                name: cells[0].querySelector('strong').textContent,
                designation: cells[1].textContent,
                department: cells[2].textContent.trim(),
                email: cells[3].querySelector('strong').nextSibling.textContent.trim(),
                reviews: cells[4].innerHTML,
                performance: cells[5].innerHTML
            };
        }
    });
    
    if (facultyData) {
        document.getElementById('facultyDetails').innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Personal Information</h6>
                    <table class="table table-sm">
                        <tr><td><strong>Name:</strong></td><td>${facultyData.name}</td></tr>
                        <tr><td><strong>Designation:</strong></td><td>${facultyData.designation}</td></tr>
                        <tr><td><strong>Department:</strong></td><td>${facultyData.department}</td></tr>
                        <tr><td><strong>Email:</strong></td><td>${facultyData.email}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Review Statistics</h6>
                    <div>${facultyData.reviews}</div>
                    <hr>
                    <h6>Performance</h6>
                    <div>${facultyData.performance}</div>
                </div>
            </div>
        `;
        modal.show();
    }
}

function editFaculty(facultyId) {
    showAlert('Edit functionality would be implemented here', 'info');
}

function deleteFaculty(facultyId) {
    if (confirm('Are you sure you want to delete this faculty member? This action cannot be undone.')) {
        showAlert('Delete functionality would be implemented here', 'warning');
    }
}

function addFaculty() {
    const form = document.getElementById('addFacultyForm');
    const formData = new FormData(form);
    
    // Validate passwords match
    const password = formData.get('password');
    const confirmPassword = formData.get('confirm_password');
    
    if (password !== confirmPassword) {
        showAlert('Passwords do not match', 'danger');
        return;
    }
    
    showAlert('Add faculty functionality would be implemented here', 'info');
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
