<?php
$page_title = 'All Achievements';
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
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$date_from = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : '';

// Build query
$query = "SELECT a.*, s.name as student_name, s.register_number, s.year, s.department 
          FROM achievements a 
          JOIN student s ON a.student_id = s.student_id 
          WHERE s.department = ?";
$params = ["s", $faculty['department']];

if (!empty($search)) {
    $query .= " AND (a.title LIKE ? OR a.description LIKE ? OR s.name LIKE ? OR s.register_number LIKE ?)";
    $params[0] .= "ssss";
    $params[] = "%$search%";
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
$stmt->bind_param(...$params);
$stmt->execute();
$achievements = $stmt->get_result();

// Get unique categories for filter
$category_stmt = $conn->prepare("SELECT DISTINCT category FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ?");
$category_stmt->bind_param("s", $faculty['department']);
$category_stmt->execute();
$categories = $category_stmt->get_result();

// Get statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ?");
$stats_stmt->bind_param("s", $faculty['department']);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$stmt->close();
$category_stmt->close();
$stats_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">All Department Achievements</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
            <a href="reports.php" class="btn btn-sm btn-primary">
                <i class="fas fa-chart-bar me-1"></i> Generate Report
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
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total</div>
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

<!-- Advanced Filters -->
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
            <div class="col-md-3">
                <input type="date" class="form-control" name="date_from" 
                       placeholder="From date" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_to" 
                       placeholder="To date" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="col-md-12">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i> Apply Filters
                    </button>
                    <a href="all_achievements.php" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Achievements Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            Department Achievements 
            <?php if (!empty($search) || !empty($status_filter) || !empty($category_filter) || !empty($year_filter) || !empty($date_from) || !empty($date_to)): ?>
                <small class="text-muted">(Filtered)</small>
            <?php endif; ?>
        </h6>
        <div class="text-muted">
            <i class="fas fa-list me-1"></i> 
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
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($achievement = $achievements->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($achievement['student_name']); ?></strong>
                                    <br><small class="text-muted">
                                        <?php echo htmlspecialchars($achievement['register_number']); ?> | 
                                        Year <?php echo htmlspecialchars($achievement['year']); ?>
                                    </small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($achievement['title']); ?></strong>
                                    <?php if (!empty($achievement['description'])): ?>
                                        <br><small class="text-muted"><?php echo substr(htmlspecialchars($achievement['description']), 0, 100); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($achievement['category']); ?></span>
                                </td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
                                <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                <td>
                                    <?php if ($achievement['faculty_id']): ?>
                                        <small class="text-muted">Faculty ID: <?php echo $achievement['faculty_id']; ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Not reviewed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-primary" onclick="viewDetails(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($achievement['status'] === 'Pending'): ?>
                                            <a href="pending_achievements.php" class="btn btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($achievement['certificate_path'])): ?>
                                            <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                               target="_blank" class="btn btn-outline-primary">
                                                <i class="fas fa-file"></i>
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
                <i class="fas fa-search fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No achievements found</h4>
                <p class="text-muted">Try adjusting your filters or search criteria.</p>
                <a href="all_achievements.php" class="btn btn-primary">
                    <i class="fas fa-times me-2"></i>Clear Filters
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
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
function viewDetails(achievementId) {
    fetch('../api/get_achievement.php?id=' + achievementId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const achievement = data.achievement;
                let html = `
                    <div class="row">
                        <div class="col-md-8">
                            <h6><strong>Student:</strong> ${achievement.student_name}</h6>
                            <p><strong>Register Number:</strong> ${achievement.register_number}</p>
                            <p><strong>Department:</strong> ${achievement.department}</p>
                            <p><strong>Year:</strong> ${achievement.year}</p>
                            <h6><strong>Title:</strong> ${achievement.title}</h6>
                            <p><strong>Category:</strong> ${achievement.category}</p>
                            <p><strong>Date:</strong> ${new Date(achievement.date).toLocaleDateString()}</p>
                            <p><strong>Status:</strong> ${achievement.status}</p>
                            ${achievement.description ? `<p><strong>Description:</strong><br>${achievement.description}</p>` : ''}
                            ${achievement.remarks ? `<p><strong>Remarks:</strong><br>${achievement.remarks}</p>` : ''}
                        </div>
                        <div class="col-md-4">
                            ${achievement.certificate_path ? 
                                `<h6><strong>Certificate:</strong></h6>
                                <img src="../uploads/certificates/${achievement.certificate_path}" class="img-fluid rounded mb-2" alt="Certificate">
                                <br>
                                <a href="../uploads/certificates/${achievement.certificate_path}" target="_blank" class="btn btn-sm btn-primary">
                                    <i class="fas fa-external-link-alt me-1"></i>Open in New Tab
                                </a>` : 
                                '<p class="text-muted">No certificate uploaded</p>'
                            }
                        </div>
                    </div>
                `;
                document.getElementById('achievementDetails').innerHTML = html;
                new bootstrap.Modal(document.getElementById('detailsModal')).show();
            }
        })
        .catch(error => {
            showAlert('Error loading achievement details', 'danger');
        });
}
</script>

<?php require_once '../includes/footer.php'; ?>
