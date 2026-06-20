<?php
$page_title = 'My Achievements';
require_once '../includes/header.php';
require_once '../config/database.php';

// Get student information
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get student ID
$stmt = $conn->prepare("SELECT student_id FROM student WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$student_id = $student['student_id'];

// Handle search and filter
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';

// Build query
$query = "SELECT a.*, f.faculty_name FROM achievements a 
          LEFT JOIN faculty f ON a.faculty_id = f.faculty_id 
          WHERE a.student_id = ?";
$params = ["i", $student_id];

if (!empty($search)) {
    $query .= " AND (a.title LIKE ? OR a.description LIKE ?)";
    $params[0] .= "ss";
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

$query .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param(...$params);
$stmt->execute();
$achievements = $stmt->get_result();

// Get unique categories for filter
$category_stmt = $conn->prepare("SELECT DISTINCT category FROM achievements WHERE student_id = ?");
$category_stmt->bind_param("i", $student_id);
$category_stmt->execute();
$categories = $category_stmt->get_result();

$stmt->close();
$category_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">My Achievements</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="add_achievement.php" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i> Add Achievement
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Achievements</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search achievements..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3">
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
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Achievements Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">Achievement List</h6>
        <div>
            <button class="btn btn-sm btn-outline-primary" onclick="printReport()">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <button class="btn btn-sm btn-outline-success" onclick="exportToCSV('achievementsTable', 'my_achievements.csv')">
                <i class="fas fa-download me-1"></i> Export
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if ($achievements->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered" id="achievementsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Certificate</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($achievement = $achievements->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($achievement['title']); ?></strong>
                                    <?php if (!empty($achievement['description'])): ?>
                                        <br><small class="text-muted"><?php echo substr(htmlspecialchars($achievement['description']), 0, 100); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($achievement['category']); ?></td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
                                <td><?php echo getStatusBadge($achievement['status']); ?></td>
                                <td><?php echo $achievement['faculty_name'] ? htmlspecialchars($achievement['faculty_name']) : 'Not reviewed'; ?></td>
                                <td>
                                    <?php if (!empty($achievement['certificate_path'])): ?>
                                        <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                           target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">No file</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" onclick="viewAchievement(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($achievement['status'] === 'Pending'): ?>
                                            <button class="btn btn-outline-danger" onclick="deleteAchievement(<?php echo $achievement['achievement_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
                <i class="fas fa-trophy fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No achievements found</h4>
                <p class="text-muted">Start adding your achievements to track your progress.</p>
                <a href="add_achievement.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add Your First Achievement
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Achievement Details Modal -->
<div class="modal fade" id="achievementModal" tabindex="-1">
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
function viewAchievement(achievementId) {
    fetch('api/get_achievement.php?id=' + achievementId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const achievement = data.achievement;
                let html = `
                    <div class="row">
                        <div class="col-md-8">
                            <h6><strong>Title:</strong> ${achievement.title}</h6>
                            <p><strong>Category:</strong> ${achievement.category}</p>
                            <p><strong>Date:</strong> ${new Date(achievement.date).toLocaleDateString()}</p>
                            <p><strong>Status:</strong> ${getStatusBadge(achievement.status)}</p>
                            ${achievement.description ? `<p><strong>Description:</strong><br>${achievement.description}</p>` : ''}
                            ${achievement.remarks ? `<p><strong>Remarks:</strong><br>${achievement.remarks}</p>` : ''}
                        </div>
                        <div class="col-md-4">
                            ${achievement.certificate_path ? 
                                `<img src="../uploads/certificates/${achievement.certificate_path}" class="img-fluid rounded" alt="Certificate">` : 
                                '<p class="text-muted">No certificate uploaded</p>'
                            }
                        </div>
                    </div>
                `;
                document.getElementById('achievementDetails').innerHTML = html;
                new bootstrap.Modal(document.getElementById('achievementModal')).show();
            }
        })
        .catch(error => {
            showAlert('Error loading achievement details', 'danger');
        });
}

function deleteAchievement(achievementId) {
    if (confirm('Are you sure you want to delete this achievement?')) {
        fetch('api/delete_achievement.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'achievement_id=' + achievementId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            showAlert('Error deleting achievement', 'danger');
        });
    }
}

function getStatusBadge(status) {
    const badgeClass = status === 'Approved' ? 'success' : (status === 'Rejected' ? 'danger' : 'warning');
    return `<span class="badge bg-${badgeClass}">${status}</span>`;
}
</script>

<?php require_once '../includes/footer.php'; ?>
