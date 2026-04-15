<?php
/**
 * Login page with registration functionality
 */

// Include database connection and functions
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// If user is already logged in, redirect to dashboard
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$form_mode = isset($_GET['mode']) ? $_GET['mode'] : 'login';
$errors = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Handle login form submission
        if ($_POST['action'] === 'login') {
            $email = isset($_POST['email']) ? $_POST['email'] : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            // Basic validation
            if (empty($email)) {
                $errors[] = 'Email is required';
            }
            if (empty($password)) {
                $errors[] = 'Password is required';
            }
            
            // If no validation errors, attempt to login
            if (empty($errors)) {
                $login_result = login_teacher($email, $password);
                
                if ($login_result['status'] === 'success') {
                    // Set a success message
                    $_SESSION['flash_message'] = 'Login successful! Welcome back.';
                    $_SESSION['flash_type'] = 'success';
                    
                    // Redirect to dashboard
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $errors[] = $login_result['message'];
                }
            }
            $form_mode = 'login';
        }
        
        // Handle registration form submission
        else if ($_POST['action'] === 'register') {
            $teacher_id = isset($_POST['teacher_id']) ? $_POST['teacher_id'] : '';
            $first_name = isset($_POST['first_name']) ? $_POST['first_name'] : '';
            $last_name = isset($_POST['last_name']) ? $_POST['last_name'] : '';
            $email = isset($_POST['email']) ? $_POST['email'] : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $password_confirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
            
            // Basic validation
            if (empty($teacher_id)) {
                $errors[] = 'Teacher ID is required';
            }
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
            if (empty($password)) {
                $errors[] = 'Password is required';
            } elseif (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters long';
            }
            if ($password !== $password_confirm) {
                $errors[] = 'Passwords do not match';
            }
            
            // Check if email already exists
            if (empty($errors)) {
                $email_check = clean_input($email);
                $query = "SELECT id FROM teachers WHERE email = '$email_check'";
                $result = $conn->query($query);
                
                if ($result && $result->num_rows > 0) {
                    $errors[] = 'Email address is already in use';
                }
            }
            
            // If no validation errors, attempt to register
            if (empty($errors)) {
                // Default is_admin value is 0 (not admin)
                $result = add_teacher($teacher_id, $first_name, $last_name, $email, $password, 0);
                
                if ($result) {
                    // Set a success message
                    $_SESSION['flash_message'] = 'Registration successful! You can now log in.';
                    $_SESSION['flash_type'] = 'success';
                    
                    // Redirect to login page
                    header('Location: login.php');
                    exit;
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
            $form_mode = 'register';
        }
    }
}

// Set page title
$page_title = ($form_mode === 'register') ? 'Register' : 'Login';

// Include header
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs spb-tabs">
                    <li class="nav-item">
                        <a class="nav-link<?php echo ($form_mode === 'login') ? ' active' : ''; ?>" href="?mode=login">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php echo ($form_mode === 'register') ? ' active' : ''; ?>" href="?mode=register">Register</a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if ($form_mode === 'login'): ?>
                    <!-- Login Form -->
                    <form method="POST" action="login.php" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="login">
                        <h3 class="text-center mb-4">Teacher Login</h3>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label required">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter your email address.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label required">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <!-- Registration Form -->
                    <form method="POST" action="login.php" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="register">
                        <h3 class="text-center mb-4">Teacher Registration</h3>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label required">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo isset($first_name) ? htmlspecialchars($first_name) : ''; ?>" required>
                                <div class="invalid-feedback">Please enter your first name.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label required">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo isset($last_name) ? htmlspecialchars($last_name) : ''; ?>" required>
                                <div class="invalid-feedback">Please enter your last name.</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="teacher_id" class="form-label required">Teacher ID</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                <input type="text" class="form-control" id="teacher_id" name="teacher_id" value="<?php echo isset($teacher_id) ? htmlspecialchars($teacher_id) : ''; ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter your teacher ID.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label required">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label required">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label required">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                            </div>
                            <div class="invalid-feedback">Passwords must match.</div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus"></i> Register
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 