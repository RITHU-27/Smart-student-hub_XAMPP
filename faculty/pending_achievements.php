<?php
$page_title = 'Pending Achievements';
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
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';

// Build query for pending achievements
$query = "SELECT a.*, s.name as student_name, s.register_number, s.year 
          FROM achievements a 
          JOIN student s ON a.student_id = s.student_id 
          WHERE s.department = ? AND a.status = 'Pending'";
$params = ["s", $faculty['department']];

if (!empty($search)) {
    $query .= " AND (a.title LIKE ? OR a.description LIKE ? OR s.name LIKE ?)";
    $params[0] .= "sss";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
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
$category_stmt = $conn->prepare("SELECT DISTINCT category FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE s.department = ? AND a.status = 'Pending'");
$category_stmt->bind_param("s", $faculty['department']);
$category_stmt->execute();
$categories = $category_stmt->get_result();

$stmt->close();
$category_stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Pending Achievements</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filter Pending Achievements</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Search by student name or achievement..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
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
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Pending Achievements Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">Achievements Awaiting Review</h6>
        <div class="text-warning">
            <i class="fas fa-clock me-1"></i> 
            <span id="pendingCount"><?php echo $achievements->num_rows; ?></span> pending
        </div>
    </div>
    <div class="card-body">
        <?php if ($achievements->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Achievement</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Certificate</th>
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
                                        <br><small class="text-muted"><?php echo substr(htmlspecialchars($achievement['description']), 0, 80); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($achievement['category']); ?></td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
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
                                        <button class="btn btn-success" onclick="reviewAchievement(<?php echo $achievement['achievement_id']; ?>, 'approve')">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button class="btn btn-danger" onclick="reviewAchievement(<?php echo $achievement['achievement_id']; ?>, 'reject')">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                        <button class="btn btn-primary" onclick="viewDetails(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-eye"></i>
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
                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                <h4 class="text-muted">All Caught Up!</h4>
                <p class="text-muted">No pending achievements to review at the moment.</p>
                <a href="all_achievements.php" class="btn btn-primary">
                    <i class="fas fa-list me-2"></i>View All Achievements
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalTitle">Review Achievement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="reviewForm" method="POST" action="../api/update_achievement.php">
                <div class="modal-body">
                    <input type="hidden" name="achievement_id" id="reviewAchievementId">
                    <input type="hidden" name="status" id="reviewStatus">
                    
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3" 
                                  placeholder="Add your comments or feedback..." required></textarea>
                        <div class="invalid-feedback">Please provide remarks for your decision.</div>
                    </div>
                    
                    <div id="reviewMessage" class="alert alert-info d-none">
                        <!-- Message will be displayed here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="reviewSubmitBtn">
                        <!-- Button text will be set dynamically -->
                    </button>
                </div>
            </form>
        </div>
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
function reviewAchievement(achievementId, action) {
    const modal = new bootstrap.Modal(document.getElementById('reviewModal'));
    const title = document.getElementById('reviewModalTitle');
    const statusInput = document.getElementById('reviewStatus');
    const submitBtn = document.getElementById('reviewSubmitBtn');
    const message = document.getElementById('reviewMessage');
    
    document.getElementById('reviewAchievementId').value = achievementId;
    statusInput.value = action === 'approve' ? 'Approved' : 'Rejected';
    
    if (action === 'approve') {
        title.textContent = 'Approve Achievement';
        submitBtn.className = 'btn btn-success';
        submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Approve';
        message.className = 'alert alert-success';
        message.innerHTML = '<i class="fas fa-info-circle me-2"></i>You are about to approve this achievement. This action cannot be undone.';
    } else {
        title.textContent = 'Reject Achievement';
        submitBtn.className = 'btn btn-danger';
        submitBtn.innerHTML = '<i class="fas fa-times me-2"></i>Reject';
        message.className = 'alert alert-danger';
        message.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>You are about to reject this achievement. Please provide specific reasons.';
    }
    
    message.classList.remove('d-none');
    modal.show();
}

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
                            <h6><strong>Title:</strong> ${achievement.title}</h6>
                            <p><strong>Category:</strong> ${achievement.category}</p>
                            <p><strong>Date:</strong> ${new Date(achievement.date).toLocaleDateString()}</p>
                            ${achievement.description ? `<p><strong>Description:</strong><br>${achievement.description}</p>` : ''}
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

// Handle review form submission
document.getElementById('reviewForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = document.getElementById('reviewSubmitBtn');
    const originalText = submitBtn.innerHTML;
    
    showLoading(submitBtn);
    
    fetch('../api/update_achievement.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('reviewModal')).hide();
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        showAlert('Error processing review', 'danger');
    })
    .finally(() => {
        hideLoading(submitBtn, originalText);
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
