<?php
$page_title = 'Add Achievement';
require_once '../includes/header.php';
require_once '../config/database.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $category = sanitizeInput($_POST['category']);
    $description = sanitizeInput($_POST['description']);
    $date = $_POST['date'];
    
    if (empty($title) || empty($category) || empty($date)) {
        $error_message = "Please fill in all required fields.";
    } else {
        $database = new Database();
        $conn = $database->getConnection();
        
        // Get student ID
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT student_id FROM student WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        $student_id = $student['student_id'];
        
        // Handle certificate upload
        $certificate_path = '';
        if (isset($_FILES['certificate']) && $_FILES['certificate']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadFile($_FILES['certificate'], '../uploads/certificates/', ['jpg', 'jpeg', 'png', 'pdf']);
            if ($upload_result['success']) {
                $certificate_path = $upload_result['filename'];
            } else {
                $error_message = $upload_result['message'];
            }
        }
        
        if (empty($error_message)) {
            $stmt = $conn->prepare("INSERT INTO achievements (student_id, title, category, description, certificate_path, date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $student_id, $title, $category, $description, $certificate_path, $date);
            
            if ($stmt->execute()) {
                $success_message = "Achievement added successfully! It will be reviewed by faculty.";
            } else {
                $error_message = "Failed to add achievement. Please try again.";
            }
            
            $stmt->close();
            $database->close();
        }
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Add Achievement</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Achievement Details</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($success_message)): ?>
                    <?php echo displayAlert($success_message, 'success'); ?>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <?php echo displayAlert($error_message, 'danger'); ?>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="title" class="form-label">Achievement Title *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               placeholder="Enter achievement title" required>
                        <div class="invalid-feedback">Please provide an achievement title.</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="category" class="form-label">Category *</label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">Select category</option>
                                    <option value="Academic">Academic</option>
                                    <option value="Sports">Sports</option>
                                    <option value="Cultural">Cultural</option>
                                    <option value="Technical">Technical</option>
                                    <option value="Research">Research</option>
                                    <option value="Leadership">Leadership</option>
                                    <option value="Social Service">Social Service</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div class="invalid-feedback">Please select a category.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="date" class="form-label">Achievement Date *</label>
                                <input type="date" class="form-control" id="date" name="date" required>
                                <div class="invalid-feedback">Please provide the achievement date.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" 
                                  placeholder="Provide details about your achievement..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="certificate" class="form-label">Certificate Upload</label>
                        <div class="upload-area" onclick="document.getElementById('certificate').click()">
                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                            <p class="mb-0">Click to upload or drag and drop</p>
                            <small class="text-muted">JPG, PNG, PDF (MAX. 5MB)</small>
                            <input type="file" class="d-none" id="certificate" name="certificate" 
                                   accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div id="file-info"></div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Achievement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Guidelines</h6>
            </div>
            <div class="card-body">
                <h6 class="fw-bold">Submission Guidelines:</h6>
                <ul class="small">
                    <li>Provide accurate and detailed information</li>
                    <li>Upload clear certificates or proof documents</li>
                    <li>Ensure the achievement date is correct</li>
                    <li>Choose the most appropriate category</li>
                    <li>Submit only genuine achievements</li>
                </ul>
                
                <h6 class="fw-bold mt-3">Approval Process:</h6>
                <ol class="small">
                    <li>Your achievement will be reviewed by faculty</li>
                    <li>Status will be updated within 3-5 working days</li>
                    <li>You'll receive notifications about status changes</li>
                    <li>Approved achievements will be visible in your profile</li>
                </ol>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <small>For any queries, contact the faculty coordinator.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
