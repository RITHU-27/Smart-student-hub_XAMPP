<?php
$page_title = 'Review Achievement';
require_once '../includes/header.php';
require_once '../config/database.php';

// Check if user is logged in and is faculty
requireLogin();
if (getUserRole() !== 'faculty') {
    redirect('unauthorized.php');
}

$achievement_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($achievement_id === 0) {
    redirect('pending_achievements.php');
}

$database = new Database();
$conn = $database->getConnection();

// Get faculty information
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT f.* FROM faculty f WHERE f.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$faculty = $stmt->get_result()->fetch_assoc();

// Get achievement details with student information
$stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number, s.year, s.department 
    FROM achievements a 
    JOIN student s ON a.student_id = s.student_id 
    WHERE a.achievement_id = ? AND s.department = ?");
$stmt->bind_param("is", $achievement_id, $faculty['department']);
$stmt->execute();
$achievement = $stmt->get_result()->fetch_assoc();

if (!$achievement) {
    redirect('pending_achievements.php');
}

// Get student's previous achievements
$stmt = $conn->prepare("SELECT title, category, status, date 
    FROM achievements 
    WHERE student_id = ? AND achievement_id != ? 
    ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("ii", $achievement['student_id'], $achievement_id);
$stmt->execute();
$previous_achievements = $stmt->get_result();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = sanitizeInput($_POST['status']);
    $remarks = sanitizeInput($_POST['remarks']);
    
    if (empty($status) || empty($remarks)) {
        $error_message = "Please provide status and remarks.";
    } elseif (!in_array($status, ['Approved', 'Rejected'])) {
        $error_message = "Invalid status.";
    } else {
        // Update achievement
        $stmt = $conn->prepare("UPDATE achievements SET status = ?, remarks = ?, faculty_id = ?, updated_at = CURRENT_TIMESTAMP WHERE achievement_id = ?");
        $stmt->bind_param("ssii", $status, $remarks, $faculty['faculty_id'], $achievement_id);
        
        if ($stmt->execute()) {
            $success_message = $status === 'Approved' ? 
                'Achievement approved successfully!' : 
                'Achievement rejected with remarks.';
            
            // Refresh achievement data
            $stmt = $conn->prepare("SELECT a.*, s.name as student_name, s.register_number, s.year, s.department 
                FROM achievements a 
                JOIN student s ON a.student_id = s.student_id 
                WHERE a.achievement_id = ?");
            $stmt->bind_param("i", $achievement_id);
            $stmt->execute();
            $achievement = $stmt->get_result()->fetch_assoc();
        } else {
            $error_message = "Failed to update achievement. Please try again.";
        }
        
        $stmt->close();
    }
}

$stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Review Achievement</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="pending_achievements.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Pending
            </a>
            <a href="all_achievements.php" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-list me-1"></i> All Achievements
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Achievement Details -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Achievement Details</h6>
                <div>
                    <?php echo getStatusBadge($achievement['status']); ?>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($success_message)): ?>
                    <?php echo displayAlert($success_message, 'success'); ?>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <?php echo displayAlert($error_message, 'danger'); ?>
                <?php endif; ?>
                
                <!-- Student Information -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-primary">Student Information</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td><?php echo htmlspecialchars($achievement['student_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Register Number:</strong></td>
                                <td><?php echo htmlspecialchars($achievement['register_number']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Department:</strong></td>
                                <td><?php echo htmlspecialchars($achievement['department']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Year:</strong></td>
                                <td>Year <?php echo $achievement['year']; ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-primary">Achievement Information</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td><strong>Title:</strong></td>
                                <td><?php echo htmlspecialchars($achievement['title']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Category:</strong></td>
                                <td><span class="badge bg-info"><?php echo htmlspecialchars($achievement['category']); ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td><?php echo formatDate($achievement['date']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Submitted:</strong></td>
                                <td><?php echo formatDate($achievement['created_at']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <h6 class="text-primary">Description</h6>
                    <div class="card bg-light">
                        <div class="card-body">
                            <?php if (!empty($achievement['description'])): ?>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($achievement['description'])); ?></p>
                            <?php else: ?>
                                <p class="text-muted mb-0">No description provided.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Certificate -->
                <div class="mb-4">
                    <h6 class="text-primary">Certificate/Proof</h6>
                    <?php if (!empty($achievement['certificate_path'])): ?>
                        <div class="card bg-light">
                            <div class="card-body text-center">
                                <img src="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                     class="img-fluid rounded mb-3" alt="Certificate" style="max-height: 400px;">
                                <br>
                                <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                   target="_blank" class="btn btn-sm btn-primary">
                                    <i class="fas fa-external-link-alt me-1"></i>Open in New Tab
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            No certificate uploaded for this achievement.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Review Form (only if pending) -->
                <?php if ($achievement['status'] === 'Pending'): ?>
                    <div class="card border-primary">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">Review This Achievement</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Decision *</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="">Select your decision</option>
                                        <option value="Approved">Approve</option>
                                        <option value="Rejected">Reject</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="remarks" class="form-label">Remarks *</label>
                                    <textarea class="form-control" id="remarks" name="remarks" rows="4" 
                                              placeholder="Provide detailed feedback for your decision..." required></textarea>
                                    <div class="form-text">
                                        Your remarks will be visible to the student. Please be constructive and specific.
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check me-2"></i>Submit Review
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="history.back()">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Review Results -->
                    <div class="card border-<?php echo $achievement['status'] === 'Approved' ? 'success' : 'danger'; ?>">
                        <div class="card-header bg-<?php echo $achievement['status'] === 'Approved' ? 'success' : 'danger'; ?> text-white">
                            <h6 class="mb-0">Review Results</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Status:</strong> <?php echo getStatusBadge($achievement['status']); ?></p>
                                    <p><strong>Reviewed by:</strong> Faculty ID <?php echo $achievement['faculty_id']; ?></p>
                                    <p><strong>Review Date:</strong> <?php echo formatDate($achievement['updated_at']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Remarks:</strong></p>
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <?php if (!empty($achievement['remarks'])): ?>
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($achievement['remarks'])); ?></p>
                                            <?php else: ?>
                                                <p class="text-muted mb-0">No remarks provided.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Student History -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Student's Previous Achievements</h6>
            </div>
            <div class="card-body">
                <?php if ($previous_achievements->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($prev = $previous_achievements->fetch_assoc()): ?>
                            <div class="list-group-item px-0">
                                <h6 class="mb-1"><?php echo htmlspecialchars($prev['title']); ?></h6>
                                <p class="mb-1">
                                    <small class="text-muted"><?php echo htmlspecialchars($prev['category']); ?> | <?php echo formatDate($prev['date']); ?></small>
                                </p>
                                <?php echo getStatusBadge($prev['status']); ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No previous achievements found.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Review Guidelines -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Review Guidelines</h6>
            </div>
            <div class="card-body">
                <h6 class="fw-bold">Approval Criteria:</h6>
                <ul class="small">
                    <li>Verify authenticity of the achievement</li>
                    <li>Check if certificate/proof is valid</li>
                    <li>Ensure achievement is relevant to academics</li>
                    <li>Verify date and category accuracy</li>
                    <li>Consider the significance level</li>
                </ul>
                
                <h6 class="fw-bold mt-3">Rejection Reasons:</h6>
                <ul class="small">
                    <li>Invalid or fake certificates</li>
                    <li>Irrelevant achievements</li>
                    <li>Insufficient proof provided</li>
                    <li>Duplicate submissions</li>
                    <li>False or misleading information</li>
                </ul>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <small>Your review helps maintain the integrity of the achievement system.</small>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Department Stats</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <div class="h5 mb-0 text-success"><?php echo $faculty['department'] === 'Computer Science' ? '125' : '89'; ?></div>
                        <small class="text-muted">Approved</small>
                    </div>
                    <div class="col-4">
                        <div class="h5 mb-0 text-warning"><?php echo $faculty['department'] === 'Computer Science' ? '23' : '18'; ?></div>
                        <small class="text-muted">Pending</small>
                    </div>
                    <div class="col-4">
                        <div class="h5 mb-0 text-danger"><?php echo $faculty['department'] === 'Computer Science' ? '12' : '8'; ?></div>
                        <small class="text-muted">Rejected</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
