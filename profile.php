<?php
/**
 * User Profile Management
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Require user to be logged in
require_login();

// Get current user data
$user_id = get_current_user_id();
$teacher = get_teacher($user_id);

// Initialize variables
$errors = [];
$success = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Profile update form
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $first_name = isset($_POST['first_name']) ? $_POST['first_name'] : '';
        $last_name = isset($_POST['last_name']) ? $_POST['last_name'] : '';
        $email = isset($_POST['email']) ? $_POST['email'] : '';
        $teacher_id = isset($_POST['teacher_id']) ? $_POST['teacher_id'] : '';
        
        // Basic validation
        if (empty($first_name)) {
            $errors[] = 'First name is required';
        }
        if (empty($last_name)) {
            $errors[] = 'Last name is required';
        }
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        if (empty($teacher_id)) {
            $errors[] = 'Teacher ID is required';
        }
        
        // Check if email already exists (except for current user)
        if (empty($errors) && $email !== $teacher['email']) {
            $email_check = clean_input($email);
            $query = "SELECT id FROM teachers WHERE email = '$email_check' AND id != $user_id";
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                $errors[] = 'Email address is already in use';
            }
        }
        
        // If no errors, update profile
        if (empty($errors)) {
            $first_name = clean_input($first_name);
            $last_name = clean_input($last_name);
            $email = clean_input($email);
            $teacher_id = clean_input($teacher_id);
            
            $query = "UPDATE teachers SET 
                      first_name = '$first_name',
                      last_name = '$last_name',
                      email = '$email',
                      teacher_id = '$teacher_id'
                      WHERE id = $user_id";
                      
            if ($conn->query($query)) {
                $success[] = 'Profile updated successfully!';
                
                // Update session variables
                $_SESSION['name'] = $first_name . ' ' . $last_name;
                $_SESSION['email'] = $email;
                $_SESSION['teacher_id'] = $teacher_id;
                
                // Refresh teacher data
                $teacher = get_teacher($user_id);
            } else {
                $errors[] = 'Failed to update profile: ' . $conn->error;
            }
        }
    }
    
    // Password change form
    elseif (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        
        // Basic validation
        if (empty($current_password)) {
            $errors[] = 'Current password is required';
        }
        if (empty($new_password)) {
            $errors[] = 'New password is required';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters long';
        }
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
        
        // Verify current password
        if (empty($errors) && !password_verify($current_password, $teacher['password'])) {
            $errors[] = 'Current password is incorrect';
        }
        
        // If no errors, update password
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $query = "UPDATE teachers SET password = '$hashed_password' WHERE id = $user_id";
            
            if ($conn->query($query)) {
                $success[] = 'Password updated successfully!';
            } else {
                $errors[] = 'Failed to update password: ' . $conn->error;
            }
        }
    }
}

// Set page title and header
$page_title = 'My Profile';
$page_header = 'My Profile';

// Include header
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <!-- Profile Card -->
        <div class="card mb-4">
            <div class="card-body text-center">
                <div class="avatar-circle mb-3">
                    <span class="initials">
                        <?php echo substr($teacher['first_name'], 0, 1) . substr($teacher['last_name'], 0, 1); ?>
                    </span>
                </div>
                <h4 class="card-title"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h4>
                <p class="text-muted"><?php echo $teacher['is_admin'] ? 'Administrator' : 'Teacher'; ?></p>
                <p class="text-muted"><i class="fas fa-id-card me-2"></i><?php echo htmlspecialchars($teacher['teacher_id']); ?></p>
                <p class="text-muted"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($teacher['email']); ?></p>
            </div>
        </div>
        
        <!-- Stats Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Activity Statistics</h5>
            </div>
            <div class="card-body">
                <?php
                // Get statistics for this teacher
                $query = "SELECT COUNT(*) as total FROM activities WHERE teacher_id = $user_id";
                $result = $conn->query($query);
                $total_activities = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
                
                // Get total students in activities
                $query = "SELECT COUNT(DISTINCT ap.student_id) as total 
                          FROM activity_participants ap
                          JOIN activities a ON ap.activity_id = a.id
                          WHERE a.teacher_id = $user_id";
                $result = $conn->query($query);
                $total_students = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
                ?>
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="ms-3">
                        <div class="fs-5"><?php echo $total_activities; ?></div>
                        <div class="text-muted">Activities Created</div>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-success">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="ms-3">
                        <div class="fs-5"><?php echo $total_students; ?></div>
                        <div class="text-muted">Students in Activities</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Profile Update Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Update Profile</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors) && isset($_POST['action']) && $_POST['action'] === 'update_profile'): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success) && isset($_POST['action']) && $_POST['action'] === 'update_profile'): ?>
                    <div class="alert alert-success">
                        <ul class="mb-0">
                            <?php foreach ($success as $msg): ?>
                                <li><?php echo $msg; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="profile.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($teacher['first_name']); ?>" required>
                            <div class="invalid-feedback">First name is required</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($teacher['last_name']); ?>" required>
                            <div class="invalid-feedback">Last name is required</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                        <div class="invalid-feedback">Valid email is required</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="teacher_id" class="form-label">Teacher ID</label>
                        <input type="text" class="form-control" id="teacher_id" name="teacher_id" value="<?php echo htmlspecialchars($teacher['teacher_id']); ?>" required>
                        <div class="invalid-feedback">Teacher ID is required</div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Change Password Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Change Password</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors) && isset($_POST['action']) && $_POST['action'] === 'change_password'): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success) && isset($_POST['action']) && $_POST['action'] === 'change_password'): ?>
                    <div class="alert alert-success">
                        <ul class="mb-0">
                            <?php foreach ($success as $msg): ?>
                                <li><?php echo $msg; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="profile.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="invalid-feedback">Current password is required</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="invalid-feedback">New password must be at least 6 characters</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <div class="invalid-feedback">Passwords must match</div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-key me-2"></i>Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 100px;
    height: 100px;
    background-color: #007bff;
    text-align: center;
    border-radius: 50%;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
}
.initials {
    font-size: 40px;
    color: white;
    font-weight: bold;
}
.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
}
</style>

<script>
// Enable form validation
(function() {
    'use strict';
    
    var forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php include 'includes/footer.php'; ?> 