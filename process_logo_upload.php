<?php
/**
 * Process Logo Upload
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Require admin login
require_login();

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    set_flash_message('You do not have permission to access this page.', 'danger');
    header('Location: dashboard.php');
    exit;
}

// Process logo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = upload_school_logo();
    
    if ($result['success']) {
        set_flash_message('School logo updated successfully!', 'success');
    } else {
        set_flash_message($result['message'], 'danger');
    }
    
    // Redirect back to dashboard
    header('Location: dashboard.php');
    exit;
} else {
    // If not POST request, redirect to dashboard
    header('Location: dashboard.php');
    exit;
}
?> 