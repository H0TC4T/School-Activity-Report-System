<?php
/**
 * Authentication Functions
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection if not already included
if (!function_exists('clean_input')) {
    require_once 'db_connection.php';
}

/**
 * Login a teacher
 * 
 * @param string $email Teacher's email
 * @param string $password Teacher's password
 * @return array Login result
 */
function login_teacher($email, $password) {
    global $conn;
    
    $email = clean_input($email);
    
    // Query to get teacher with matching email
    $query = "SELECT * FROM teachers WHERE email = '$email'";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $teacher = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $teacher['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $teacher['id'];
            $_SESSION['user_type'] = 'teacher';
            $_SESSION['teacher_id'] = $teacher['teacher_id'];
            $_SESSION['name'] = $teacher['first_name'] . ' ' . $teacher['last_name'];
            $_SESSION['email'] = $teacher['email'];
            $_SESSION['is_admin'] = $teacher['is_admin'];
            $_SESSION['logged_in'] = true;
            
            return array(
                'status' => 'success',
                'message' => 'Login successful!',
                'teacher' => $teacher
            );
        } else {
            return array(
                'status' => 'error',
                'message' => 'Invalid password.'
            );
        }
    } else {
        return array(
            'status' => 'error',
            'message' => 'No account found with that email address.'
        );
    }
}

/**
 * Log out the current user
 */
function logout() {
    // Clear all session variables
    $_SESSION = array();
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}

/**
 * Check if a user is logged in
 * 
 * @return bool True if user is logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Check if the current user is an admin
 * 
 * @return bool True if user is an admin, false otherwise
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

/**
 * Get current user ID
 * 
 * @return int|null User ID if logged in, null otherwise
 */
function get_current_user_id() {
    return is_logged_in() ? $_SESSION['user_id'] : null;
}

/**
 * Redirect if not logged in
 * 
 * @param string $redirect_url URL to redirect to if not logged in
 */
function require_login($redirect_url = 'login.php') {
    if (!is_logged_in()) {
        header('Location: ' . $redirect_url);
        exit;
    }
}

/**
 * Redirect if not an admin
 * 
 * @param string $redirect_url URL to redirect to if not an admin
 */
function require_admin($redirect_url = 'index.php') {
    if (!is_admin()) {
        header('Location: ' . $redirect_url);
        exit;
    }
}

/**
 * Check if teacher has access to specific activity
 * 
 * @param int $activity_id Activity ID
 * @param int $teacher_id Teacher ID
 * @return bool True if teacher has access, false otherwise
 */
function teacher_has_activity_access($activity_id, $teacher_id = null) {
    global $conn;
    
    if ($teacher_id === null) {
        $teacher_id = get_current_user_id();
        if ($teacher_id === null) {
            return false;
        }
    }
    
    // Admins have access to all activities
    if (is_admin()) {
        return true;
    }
    
    $activity_id = (int)$activity_id;
    $teacher_id = (int)$teacher_id;
    
    // Check if teacher is the owner of the activity
    $query = "SELECT id FROM activities WHERE id = $activity_id AND teacher_id = $teacher_id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return true;
    }
    
    // Check if activity is public
    $query = "SELECT id FROM activities WHERE id = $activity_id AND is_public = 1";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return true;
    }
    
    return false;
} 