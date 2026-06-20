<?php
require_once 'config/database.php';
require_once 'config/functions.php';

// If user is already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    $role = getUserRole();
    switch ($role) {
        case 'student':
            redirect('student/dashboard.php');
            break;
        case 'faculty':
            redirect('faculty/dashboard.php');
            break;
        case 'admin':
            redirect('admin/dashboard.php');
            break;
    }
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = sanitizeInput($_POST['role']);
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!validateEmail($email)) {
        $error_message = "Please enter a valid email address.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            // Test database connection
            if ($conn->connect_error) {
                $error_message = "Database connection failed: " . $conn->connect_error;
            }
            
            // Check if username or email already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            if (!$stmt) {
                $error_message = "Database prepare failed: " . $conn->error;
            } else {
                $stmt->bind_param("ss", $username, $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error_message = "Username or email already exists.";
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert user
                    $stmt = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
                    if (!$stmt) {
                        $error_message = "User insert prepare failed: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssss", $username, $hashed_password, $email, $role);
                        
                        if ($stmt->execute()) {
                            $user_id = $conn->insert_id;
                            
                            // Insert role-specific data
                            if ($role === 'student') {
                                $name = sanitizeInput($_POST['name'] ?? '');
                                $register_number = sanitizeInput($_POST['register_number'] ?? '');
                                $department = sanitizeInput($_POST['department'] ?? '');
                                $year = intval($_POST['year'] ?? 0);
                                $phone_number = sanitizeInput($_POST['phone_number'] ?? '');
                                
                                // Validate student-specific fields
                                if (empty($name) || empty($register_number) || empty($department) || empty($year)) {
                                    $error_message = "Please fill in all required student fields.";
                                } elseif ($year < 1 || $year > 4) {
                                    $error_message = "Year must be between 1 and 4.";
                                } else {
                                    $stmt = $conn->prepare("INSERT INTO student (user_id, name, register_number, department, year, phone_number) VALUES (?, ?, ?, ?, ?, ?)");
                                    if (!$stmt) {
                                        $error_message = "Student insert prepare failed: " . $conn->error;
                                    } else {
                                        $stmt->bind_param("isssis", $user_id, $name, $register_number, $department, $year, $phone_number);
                                        if (!$stmt->execute()) {
                                            $error_message = "Student insert failed: " . $stmt->error;
                                        }
                                    }
                                }
                            } elseif ($role === 'faculty') {
                                $faculty_name = sanitizeInput($_POST['faculty_name']);
                                $department = sanitizeInput($_POST['faculty_department']);
                                $designation = sanitizeInput($_POST['designation']);
                                
                                // Validate faculty-specific fields
                                if (empty($faculty_name) || empty($department) || empty($designation)) {
                                    $error_message = "Please fill in all required faculty fields.";
                                } else {
                                    $stmt = $conn->prepare("INSERT INTO faculty (user_id, faculty_name, department, designation) VALUES (?, ?, ?, ?)");
                                    if (!$stmt) {
                                        $error_message = "Faculty insert prepare failed: " . $conn->error;
                                    } else {
                                        $stmt->bind_param("isss", $user_id, $faculty_name, $department, $designation);
                                        if (!$stmt->execute()) {
                                            $error_message = "Faculty insert failed: " . $stmt->error;
                                        }
                                    }
                                }
                            } elseif ($role === 'admin') {
                                $admin_name = sanitizeInput($_POST['admin_name']);
                                
                                // Validate admin-specific fields
                                if (empty($admin_name)) {
                                    $error_message = "Please fill in all required admin fields.";
                                } else {
                                    $stmt = $conn->prepare("INSERT INTO admin (user_id, admin_name) VALUES (?, ?)");
                                    if (!$stmt) {
                                        $error_message = "Admin insert prepare failed: " . $conn->error;
                                    } else {
                                        $stmt->bind_param("is", $user_id, $admin_name);
                                        if (!$stmt->execute()) {
                                            $error_message = "Admin insert failed: " . $stmt->error;
                                        }
                                    }
                                }
                            }
                            
                            if (empty($error_message)) {
                                $success_message = "Registration successful! You can now login.";
                            }
                        } else {
                            $error_message = "User insert failed: " . $stmt->error;
                        }
                    }
                }
            }
            
            $stmt->close();
            $database->close();
        } catch (Exception $e) {
            $error_message = "Registration error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Student Achievement Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .registration-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }
        
        .registration-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,96C1248,75,1344,53,1392,42.7L1440,32L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }
        
        .registration-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            max-width: 900px;
            width: 100%;
            overflow: hidden;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        .registration-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .registration-body {
            padding: 40px;
        }
        
        .form-floating label {
            color: #6c757d;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .role-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .role-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .role-card:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }
        
        .role-card.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .role-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .role-fields {
            display: none;
            animation: slideIn 0.3s ease;
        }
        
        .role-fields.active {
            display: block !important;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        
        .validation-feedback {
            font-size: 0.875rem;
            margin-top: 5px;
        }
        
        .spinner-border {
            width: 1rem;
            height: 1rem;
        }
    </style>
</head>
<body class="registration-container">
    <div class="registration-card">
        <div class="registration-header">
            <i class="fas fa-graduation-cap fa-4x mb-3"></i>
            <h2 class="mb-2">Student Achievement System</h2>
            <p class="mb-0">Create your account to get started</p>
        </div>
        
        <div class="registration-body">
            <form id="registrationForm" method="POST" novalidate>
                <?php if (!empty($error_message)): ?>
                    <?php echo displayAlert($error_message, 'danger'); ?>
                <?php endif; ?>
                
                <?php if (!empty($success_message)): ?>
                    <?php echo displayAlert($success_message, 'success'); ?>
                <?php endif; ?>
                
                <!-- Basic Information -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                            <label for="username">Username</label>
                            <div class="invalid-feedback">Please choose a username.</div>
                            <div class="validation-feedback text-muted" id="usernameFeedback"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                            <label for="email">Email Address</label>
                            <div class="invalid-feedback">Please provide a valid email.</div>
                            <div class="validation-feedback text-muted" id="emailFeedback"></div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                            <label for="password">Password</label>
                            <div class="invalid-feedback">Password must be at least 6 characters.</div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <div class="validation-feedback text-muted" id="passwordFeedback"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                            <label for="confirm_password">Confirm Password</label>
                            <div class="invalid-feedback">Passwords must match.</div>
                            <div class="validation-feedback text-muted" id="confirmPasswordFeedback"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Role Selection -->
                <div class="mb-4">
                    <h5 class="mb-3">Select Your Role</h5>
                    <div class="role-selector">
                        <div class="role-card" data-role="student">
                            <i class="fas fa-user-graduate"></i>
                            <h6>Student</h6>
                            <small class="text-muted">Register as a student</small>
                        </div>
                        <div class="role-card" data-role="faculty">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <h6>Faculty</h6>
                            <small class="text-muted">Register as faculty</small>
                        </div>
                        <div class="role-card" data-role="admin">
                            <i class="fas fa-user-shield"></i>
                            <h6>Admin</h6>
                            <small class="text-muted">Register as admin</small>
                        </div>
                    </div>
                    <input type="hidden" id="role" name="role" required>
                    <div class="invalid-feedback">Please select a role.</div>
                </div>
                
                <!-- Role-specific Fields -->
                <div id="student_fields" class="role-fields">
                    <h5 class="mb-3">Student Information</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="name" name="name" placeholder="Full Name" required>
                                <label for="name">Full Name</label>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="register_number" name="register_number" placeholder="Register Number" required>
                                <label for="register_number">Register Number</label>
                                <div class="invalid-feedback">Please enter your register number.</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-floating mb-3">
                                <select class="form-select" id="department" name="department" required>
                                    <option value="">Select Department</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Mechanical">Mechanical</option>
                                    <option value="Civil">Civil</option>
                                </select>
                                <label for="department">Department</label>
                                <div class="invalid-feedback">Please select a department.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating mb-3">
                                <select class="form-select" id="year" name="year" required>
                                    <option value="">Select Year</option>
                                    <option value="1">1st Year</option>
                                    <option value="2">2nd Year</option>
                                    <option value="3">3rd Year</option>
                                    <option value="4">4th Year</option>
                                </select>
                                <label for="year">Year</label>
                                <div class="invalid-feedback">Please select your year.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating mb-3">
                                <input type="tel" class="form-control" id="phone_number" name="phone_number" placeholder="Phone Number">
                                <label for="phone_number">Phone Number (Optional)</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="faculty_fields" class="role-fields">
                    <h5 class="mb-3">Faculty Information</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="faculty_name" name="faculty_name" placeholder="Full Name" required>
                                <label for="faculty_name">Full Name</label>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating mb-3">
                                <select class="form-select" id="faculty_department" name="faculty_department" required>
                                    <option value="">Select Department</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Mechanical">Mechanical</option>
                                    <option value="Civil">Civil</option>
                                </select>
                                <label for="faculty_department">Department</label>
                                <div class="invalid-feedback">Please select a department.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="designation" name="designation" placeholder="Designation" required>
                                <label for="designation">Designation</label>
                                <div class="invalid-feedback">Please enter your designation.</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="admin_fields" class="role-fields">
                    <h5 class="mb-3">Admin Information</h5>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="admin_name" name="admin_name" placeholder="Full Name" required>
                                <label for="admin_name">Full Name</label>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-register" id="submitBtn">
                        <span id="submitText">Create Account</span>
                        <span id="submitSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
            
            <div class="text-center mt-4">
                <p class="mb-0">Already have an account? 
                    <a href="login.php" class="text-primary text-decoration-none">Login here</a>
                </p>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Role selection functionality
        document.querySelectorAll('.role-card').forEach(card => {
            card.addEventListener('click', function() {
                // Remove active class from all cards
                document.querySelectorAll('.role-card').forEach(c => c.classList.remove('active'));
                // Add active class to clicked card
                this.classList.add('active');
                // Set role value
                document.getElementById('role').value = this.dataset.role;
                
                // Hide all role fields
                document.querySelectorAll('.role-fields').forEach(field => field.classList.remove('active'));
                // Show selected role fields
                const roleFields = document.getElementById(this.dataset.role + '_fields');
                if (roleFields) {
                    roleFields.classList.add('active');
                }
            });
        });
        
        // Real-time validation
        const usernameInput = document.getElementById('username');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        // Username validation
        usernameInput.addEventListener('input', function() {
            const feedback = document.getElementById('usernameFeedback');
            if (this.value.length < 3) {
                feedback.textContent = 'Username must be at least 3 characters';
                feedback.className = 'validation-feedback text-warning';
            } else {
                feedback.textContent = 'Username available';
                feedback.className = 'validation-feedback text-success';
            }
        });
        
        // Email validation
        emailInput.addEventListener('input', function() {
            const feedback = document.getElementById('emailFeedback');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(this.value)) {
                feedback.textContent = 'Please enter a valid email address';
                feedback.className = 'validation-feedback text-warning';
            } else {
                feedback.textContent = 'Email format is valid';
                feedback.className = 'validation-feedback text-success';
            }
        });
        
        // Password strength indicator
        passwordInput.addEventListener('input', function() {
            const feedback = document.getElementById('passwordFeedback');
            const strengthBar = document.getElementById('passwordStrength');
            const password = this.value;
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.length >= 10) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            const strengthColors = ['#dc3545', '#ffc107', '#fd7e14', '#20c997', '#28a745'];
            const strengthTexts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            
            strengthBar.style.width = (strength * 20) + '%';
            strengthBar.style.backgroundColor = strengthColors[strength - 1] || '#dc3545';
            
            if (password.length < 6) {
                feedback.textContent = 'Password must be at least 6 characters';
                feedback.className = 'validation-feedback text-danger';
            } else {
                feedback.textContent = 'Password strength: ' + strengthTexts[strength - 1];
                feedback.className = 'validation-feedback text-success';
            }
        });
        
        // Confirm password validation
        confirmPasswordInput.addEventListener('input', function() {
            const feedback = document.getElementById('confirmPasswordFeedback');
            if (this.value !== passwordInput.value) {
                feedback.textContent = 'Passwords do not match';
                feedback.className = 'validation-feedback text-danger';
            } else {
                feedback.textContent = 'Passwords match';
                feedback.className = 'validation-feedback text-success';
            }
        });
        
        // Form submission
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitSpinner = document.getElementById('submitSpinner');
            
            submitBtn.disabled = true;
            submitText.textContent = 'Creating Account...';
            submitSpinner.classList.remove('d-none');
            
            // Basic validation
            let isValid = true;
            const role = document.getElementById('role').value;
            
            if (!role) {
                isValid = false;
                alert('Please select a role');
            } else {
                // Ensure role fields are visible and have required attributes
                const roleFields = document.getElementById(role + '_fields');
                if (roleFields) {
                    // Make sure all required fields in the role section are actually required
                    const requiredFields = roleFields.querySelectorAll('[required]');
                    requiredFields.forEach(field => {
                        if (!field.value) {
                            isValid = false;
                        }
                    });
                }
            }
            
            if (isValid) {
                // Submit form
                this.submit();
            } else {
                // Reset button state
                submitBtn.disabled = false;
                submitText.textContent = 'Create Account';
                submitSpinner.classList.add('d-none');
                alert('Please fill in all required fields');
            }
        });
        
        // Form validation on input
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value) {
                    this.classList.add('is-invalid');
                } else {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
        });
    </script>
</body>
</html>
