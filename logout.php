<?php
/**
 * Logout page
 */

// Include auth functions
require_once 'includes/auth.php';

// Call the logout function
logout();

// Set a flash message
$_SESSION['flash_message'] = 'You have been successfully logged out.';
$_SESSION['flash_type'] = 'info';

// Redirect to login page
header('Location: login.php');
exit; 