<?php
$page_title = 'My Certificates';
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

// Get all achievements with certificates
$stmt = $conn->prepare("SELECT * FROM achievements WHERE student_id = ? AND certificate_path IS NOT NULL ORDER BY created_at DESC");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$achievements = $stmt->get_result();

// Get certificate statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total_certificates,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_certificates,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_certificates,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_certificates
    FROM achievements WHERE student_id = ? AND certificate_path IS NOT NULL");
$stmt->bind_param("i", $student['student_id']);
$stmt->execute();
$cert_stats = $stmt->get_result()->fetch_assoc();

$stmt->close();
$database->close();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">My Certificates</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="add_achievement.php" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i> Add New Achievement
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
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Certificates</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $cert_stats['total_certificates']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-certificate fa-2x text-gray-300"></i>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $cert_stats['approved_certificates']; ?></div>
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
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Review</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $cert_stats['pending_certificates']; ?></div>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $cert_stats['rejected_certificates']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Guidelines -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Certificate Upload Guidelines</h6>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6 class="fw-bold">Accepted Formats:</h6>
                <ul class="small">
                    <li>JPG, JPEG, PNG images (Max 5MB)</li>
                    <li>PDF documents (Max 5MB)</li>
                    <li>Clear, readable certificates</li>
                    <li>Official documents only</li>
                </ul>
                
                <h6 class="fw-bold mt-3">Best Practices:</h6>
                <ul class="small">
                    <li>Ensure certificate shows your name clearly</li>
                    <li>Include achievement date and issuing organization</li>
                    <li>Scan or photograph in good lighting</li>
                    <li>Crop unnecessary backgrounds</li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold">Important Notes:</h6>
                <ul class="small">
                    <li>Only upload genuine certificates</li>
                    <li>False certificates may lead to disciplinary action</li>
                    <li>Certificates are verified by faculty</li>
                    <li>Approved certificates appear in your profile</li>
                </ul>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <small>Having trouble uploading? Contact the faculty coordinator for assistance.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Certificates Grid -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">My Certificates</h6>
        <div class="text-muted">
            <i class="fas fa-certificate me-1"></i> 
            <span id="certificateCount"><?php echo $achievements->num_rows; ?></span> certificates
        </div>
    </div>
    <div class="card-body">
        <?php if ($achievements->num_rows > 0): ?>
            <div class="row">
                <?php while ($achievement = $achievements->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-img-top position-relative">
                                <img src="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                     class="card-img-top" alt="Certificate" style="height: 200px; object-fit: cover;">
                                <div class="position-absolute top-0 end-0 p-2">
                                    <?php echo getStatusBadge($achievement['status']); ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($achievement['title']); ?></h6>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($achievement['category']); ?><br>
                                        <i class="fas fa-calendar me-1"></i><?php echo formatDate($achievement['date']); ?><br>
                                        <i class="fas fa-clock me-1"></i>Uploaded: <?php echo formatDate($achievement['created_at']); ?>
                                    </small>
                                </p>
                                <?php if (!empty($achievement['description'])): ?>
                                    <p class="card-text small text-muted">
                                        <?php echo substr(htmlspecialchars($achievement['description']), 0, 100); ?>...
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-transparent">
                                <div class="btn-group w-100" role="group">
                                    <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="../uploads/certificates/<?php echo htmlspecialchars($achievement['certificate_path']); ?>" 
                                       download="certificate_<?php echo $achievement['achievement_id']; ?>.<?php echo pathinfo($achievement['certificate_path'], PATHINFO_EXTENSION); ?>" 
                                       class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                    <?php if ($achievement['status'] === 'Pending'): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteCertificate(<?php echo $achievement['achievement_id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-certificate fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No Certificates Found</h4>
                <p class="text-muted">You haven't uploaded any certificates yet.</p>
                <a href="add_achievement.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add Your First Achievement
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Certificate Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Certificate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="uploadForm" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="achievementSelect" class="form-label">Select Achievement</label>
                        <select class="form-select" id="achievementSelect" required>
                            <option value="">Choose an achievement...</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="certificateFile" class="form-label">Certificate File</label>
                        <input type="file" class="form-control" id="certificateFile" accept=".jpg,.jpeg,.png,.pdf" required>
                        <div class="form-text">JPG, PNG, PDF (Max 5MB)</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="uploadCertificate()">Upload</button>
            </div>
        </div>
    </div>
</div>

<script>
function deleteCertificate(achievementId) {
    if (confirm('Are you sure you want to delete this certificate? This action cannot be undone.')) {
        fetch('../api/delete_achievement.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `achievement_id=${achievementId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Certificate deleted successfully', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            showAlert('Error deleting certificate', 'danger');
        });
    }
}

function uploadCertificate() {
    const form = document.getElementById('uploadForm');
    const formData = new FormData(form);
    
    // Add achievement_id and certificate file
    const achievementSelect = document.getElementById('achievementSelect');
    const certificateFile = document.getElementById('certificateFile');
    
    if (!achievementSelect.value || !certificateFile.files[0]) {
        showAlert('Please select an achievement and choose a file', 'warning');
        return;
    }
    
    formData.append('achievement_id', achievementSelect.value);
    formData.append('certificate', certificateFile.files[0]);
    
    // This would need a separate API endpoint for certificate upload
    // For now, redirect to add achievement page
    window.location.href = 'add_achievement.php';
}

function showAlert(message, type) {
    // Create and show alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.card-body');
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}
</script>

<?php require_once '../includes/footer.php'; ?>
