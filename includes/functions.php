<?php
/**
 * Main Functions File for School Activity Report System
 */

// Include database connection
require_once 'db_connection.php';

/**
 * STUDENT FUNCTIONS
 */

// Get student by ID
function get_student($student_id) {
    global $conn;
    $student_id = clean_input($student_id);
    
    $query = "SELECT * FROM students WHERE student_id = '$student_id'";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

// Add new student
function add_student($student_id, $first_name, $last_name, $class = '', $email = '') {
    global $conn;
    
    $student_id = clean_input($student_id);
    $first_name = clean_input($first_name);
    $last_name = clean_input($last_name);
    $class = clean_input($class);
    $email = clean_input($email);
    
    $query = "INSERT INTO students (student_id, first_name, last_name, class, email) 
              VALUES ('$student_id', '$first_name', '$last_name', '$class', '$email')";
              
    if ($conn->query($query)) {
        return $conn->insert_id;
    }
    return false;
}

// Get all students
function get_all_students() {
    global $conn;
    
    $query = "SELECT * FROM students ORDER BY last_name, first_name";
    $result = $conn->query($query);
    
    $students = array();
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
    }
    return $students;
}

/**
 * ACTIVITY FUNCTIONS
 */

// Add new activity
function add_activity($title, $description, $type, $start_date, $end_date, $teacher_id, $is_public = 1) {
    global $conn;
    
    $title = clean_input($title);
    $description = clean_input($description);
    $type = clean_input($type);
    $start_date = clean_input($start_date);
    $end_date = clean_input($end_date);
    $teacher_id = (int)$teacher_id;
    $is_public = (int)$is_public;
    
    $query = "INSERT INTO activities (title, description, activity_type, start_date, end_date, teacher_id, is_public) 
              VALUES ('$title', '$description', '$type', '$start_date', '$end_date', $teacher_id, $is_public)";
              
    if ($conn->query($query)) {
        return $conn->insert_id;
    }
    return false;
}

// Get activity by ID
function get_activity($activity_id) {
    global $conn;
    $activity_id = (int)$activity_id;
    
    $query = "SELECT a.*, CONCAT(t.first_name, ' ', t.last_name) as teacher_name 
              FROM activities a
              LEFT JOIN teachers t ON a.teacher_id = t.id
              WHERE a.id = $activity_id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

// Get activities with filtering options
function get_activities($filters = array()) {
    global $conn;
    
    $where_clauses = array();
    $params = array();
    
    // Handle filters
    if (!empty($filters['month'])) {
        $month = (int)$filters['month'];
        $where_clauses[] = "MONTH(a.start_date) = $month";
    }
    
    if (!empty($filters['type'])) {
        $type = clean_input($filters['type']);
        $where_clauses[] = "a.activity_type = '$type'";
    }
    
    if (!empty($filters['teacher_id'])) {
        $teacher_id = (int)$filters['teacher_id'];
        $where_clauses[] = "a.teacher_id = $teacher_id";
    }
    
    if (isset($filters['is_public'])) {
        $is_public = (int)$filters['is_public'];
        $where_clauses[] = "a.is_public = $is_public";
    }
    
    // Build WHERE clause
    $where = "";
    if (!empty($where_clauses)) {
        $where = "WHERE " . implode(" AND ", $where_clauses);
    }
    
    // Build ORDER BY clause
    $order_by = "ORDER BY a.start_date DESC";
    if (!empty($filters['order_by'])) {
        switch($filters['order_by']) {
            case 'date_asc':
                $order_by = "ORDER BY a.start_date ASC";
                break;
            case 'title':
                $order_by = "ORDER BY a.title ASC";
                break;
            case 'type':
                $order_by = "ORDER BY a.activity_type ASC, a.start_date DESC";
                break;
            default:
                $order_by = "ORDER BY a.start_date DESC";
        }
    }
    
    $query = "SELECT a.*, CONCAT(t.first_name, ' ', t.last_name) as teacher_name 
              FROM activities a
              LEFT JOIN teachers t ON a.teacher_id = t.id
              $where
              $order_by";
    
    $result = $conn->query($query);
    
    $activities = array();
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $activities[] = $row;
        }
    }
    return $activities;
}

// Add student to activity
function add_student_to_activity($activity_id, $student_id, $remarks = '') {
    global $conn;
    
    $activity_id = (int)$activity_id;
    $student_id = (int)$student_id;
    $remarks = clean_input($remarks);
    
    $query = "INSERT INTO activity_participants (activity_id, student_id, remarks) 
              VALUES ($activity_id, $student_id, '$remarks')";
              
    return $conn->query($query);
}

// Get students in an activity
function get_activity_students($activity_id) {
    global $conn;
    
    $activity_id = (int)$activity_id;
    
    $query = "SELECT s.*, ap.remarks, ap.participation_date
              FROM activity_participants ap
              JOIN students s ON ap.student_id = s.id
              WHERE ap.activity_id = $activity_id
              ORDER BY s.last_name, s.first_name";
    
    $result = $conn->query($query);
    
    $students = array();
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
    }
    return $students;
}

/**
 * TEACHER FUNCTIONS
 */

// Add new teacher
function add_teacher($teacher_id, $first_name, $last_name, $email, $password, $is_admin = 0) {
    global $conn;
    
    $teacher_id = clean_input($teacher_id);
    $first_name = clean_input($first_name);
    $last_name = clean_input($last_name);
    $email = clean_input($email);
    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $is_admin = (int)$is_admin;
    
    $query = "INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) 
              VALUES ('$teacher_id', '$first_name', '$last_name', '$email', '$hashed_password', $is_admin)";
              
    if ($conn->query($query)) {
        return $conn->insert_id;
    }
    return false;
}

// Get teacher by ID
function get_teacher($teacher_id) {
    global $conn;
    
    if (is_numeric($teacher_id)) {
        $teacher_id = (int)$teacher_id;
        $query = "SELECT * FROM teachers WHERE id = $teacher_id";
    } else {
        $teacher_id = clean_input($teacher_id);
        $query = "SELECT * FROM teachers WHERE teacher_id = '$teacher_id'";
    }
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

// Verify teacher login
function verify_teacher_login($email, $password) {
    global $conn;
    
    $email = clean_input($email);
    
    $query = "SELECT * FROM teachers WHERE email = '$email'";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $teacher = $result->fetch_assoc();
        if (password_verify($password, $teacher['password'])) {
            return $teacher;
        }
    }
    return false;
}

/**
 * GROUP FUNCTIONS
 */

// Create a teacher group
function create_teacher_group($name, $description = '') {
    global $conn;
    
    $name = clean_input($name);
    $description = clean_input($description);
    
    $query = "INSERT INTO teacher_groups (group_name, description) 
              VALUES ('$name', '$description')";
              
    if ($conn->query($query)) {
        return $conn->insert_id;
    }
    return false;
}

// Add teacher to group
function add_teacher_to_group($group_id, $teacher_id) {
    global $conn;
    
    $group_id = (int)$group_id;
    $teacher_id = (int)$teacher_id;
    
    $query = "INSERT INTO group_members (group_id, teacher_id) 
              VALUES ($group_id, $teacher_id)";
              
    return $conn->query($query);
}

// Get all teachers in a group
function get_group_teachers($group_id) {
    global $conn;
    
    $group_id = (int)$group_id;
    
    $query = "SELECT t.*
              FROM group_members gm
              JOIN teachers t ON gm.teacher_id = t.id
              WHERE gm.group_id = $group_id
              ORDER BY t.last_name, t.first_name";
    
    $result = $conn->query($query);
    
    $teachers = array();
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $teachers[] = $row;
        }
    }
    return $teachers;
}

/**
 * REPORT FUNCTIONS
 */

// Create a report
function create_report($title, $description, $created_by, $report_data, $is_public = 0) {
    global $conn;
    
    $title = clean_input($title);
    $description = clean_input($description);
    $created_by = (int)$created_by;
    // $report_data = clean_input($report_data); // Do NOT clean JSON!
    $is_public = (int)$is_public;
    
    $query = "INSERT INTO reports (title, description, created_by, report_data, is_public) 
              VALUES ('$title', '$description', $created_by, '$report_data', $is_public)";
              
    if ($conn->query($query)) {
        return $conn->insert_id;
    }
    return false;
}

// Get report by ID
function get_report($report_id) {
    global $conn;
    
    $report_id = (int)$report_id;
    
    $query = "SELECT r.*, CONCAT(t.first_name, ' ', t.last_name) as creator_name
              FROM reports r
              JOIN teachers t ON r.created_by = t.id
              WHERE r.id = $report_id";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

/**
 * UTILITY FUNCTIONS
 */

// Get activity types for dropdown
function get_activity_types() {
    return array(
        'academic' => 'Academic',
        'sports' => 'Sports',
        'arts' => 'Arts & Culture',
        'community' => 'Community Service',
        'other' => 'Other'
    );
}

// Format date for display
function format_date($date) {
    return date("F j, Y", strtotime($date));
}

// Generate statistics for dashboard
function get_statistics() {
    global $conn;
    
    $stats = array();
    
    // Total students
    $query = "SELECT COUNT(*) as count FROM students";
    $result = $conn->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_students'] = $row['count'];
    } else {
        $stats['total_students'] = 0;
    }
    
    // Total activities
    $query = "SELECT COUNT(*) as count FROM activities";
    $result = $conn->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_activities'] = $row['count'];
    } else {
        $stats['total_activities'] = 0;
    }
    
    // Activities by type
    $query = "SELECT activity_type, COUNT(*) as count FROM activities GROUP BY activity_type";
    $result = $conn->query($query);
    
    $stats['activities_by_type'] = array();
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $stats['activities_by_type'][$row['activity_type']] = $row['count'];
        }
    }
    
    // Activities by month (current year)
    $year = date('Y');
    $query = "SELECT MONTH(start_date) as month, COUNT(*) as count 
              FROM activities 
              WHERE YEAR(start_date) = $year 
              GROUP BY MONTH(start_date)";
    $result = $conn->query($query);
    
    $stats['activities_by_month'] = array_fill(1, 12, 0); // Initialize all months with 0
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $stats['activities_by_month'][$row['month']] = $row['count'];
        }
    }
    
    return $stats;
}

/**
 * SETTINGS FUNCTIONS
 */

// Upload school logo
function upload_school_logo() {
    global $conn;
    $result = array(
        'success' => false,
        'message' => ''
    );
    
    // Check if file was uploaded
    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] != UPLOAD_ERR_OK) {
        $result['message'] = 'No file uploaded or upload error occurred.';
        return $result;
    }
    
    // Validate file type
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif');
    $file_type = $_FILES['logo']['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        $result['message'] = 'Invalid file type. Please upload a JPG, PNG, or GIF file.';
        return $result;
    }
    
    // Validate file size (max 2MB)
    $max_size = 2 * 1024 * 1024; // 2MB in bytes
    if ($_FILES['logo']['size'] > $max_size) {
        $result['message'] = 'File size is too large. Maximum allowed size is 2MB.';
        return $result;
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = 'assets/images/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
    $new_filename = 'school_logo_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    // Move uploaded file
    if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
        // Delete old logo file if exists
        $old_logo_path = get_setting('school_logo');
        if ($old_logo_path && file_exists($old_logo_path) && $old_logo_path != $upload_path) {
            @unlink($old_logo_path);
        }
        
        // Update database setting
        set_setting('school_logo', $upload_path);
        
        $result['success'] = true;
        $result['message'] = 'Logo uploaded successfully.';
    } else {
        $result['message'] = 'Failed to move uploaded file.';
    }
    
    return $result;
}

// Get school logo path
function get_school_logo() {
    $logo_path = get_setting('school_logo');
    if ($logo_path && file_exists($logo_path)) {
        return $logo_path;
    }
    return false;
}

// Get setting from database
function get_setting($key) {
    global $conn;
    $key = clean_input($key);
    
    // Create settings table if it doesn't exist
    ensure_settings_table_exists();
    
    $query = "SELECT value FROM settings WHERE setting_key = '$key'";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['value'];
    }
    
    return false;
}

// Set setting in database
function set_setting($key, $value) {
    global $conn;
    $key = clean_input($key);
    $value = clean_input($value);
    
    // Create settings table if it doesn't exist
    ensure_settings_table_exists();
    
    // Check if setting already exists
    $check_query = "SELECT id FROM settings WHERE setting_key = '$key'";
    $check_result = $conn->query($check_query);
    
    if ($check_result && $check_result->num_rows > 0) {
        // Update existing setting
        $update_query = "UPDATE settings SET value = '$value', updated_at = NOW() WHERE setting_key = '$key'";
        return $conn->query($update_query);
    } else {
        // Insert new setting
        $insert_query = "INSERT INTO settings (setting_key, value, created_at, updated_at) 
                         VALUES ('$key', '$value', NOW(), NOW())";
        return $conn->query($insert_query);
    }
}

// Ensure settings table exists
function ensure_settings_table_exists() {
    global $conn;
    
    $query = "CREATE TABLE IF NOT EXISTS settings (
        id INT(11) NOT NULL AUTO_INCREMENT,
        setting_key VARCHAR(255) NOT NULL,
        value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY (setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    return $conn->query($query);
}

// Set flash message
function set_flash_message($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
} 