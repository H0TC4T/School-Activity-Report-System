<?php
/**
 * Script to add the principal as an administrator
 */

// Include database connection and functions
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

// Principal information
$teacher_id = 'PRINCIPAL001';
$first_name = 'Principal';
$last_name = 'Administrator';
$email = 'principal@school.edu';
$password = 'Admin@123'; // This should be changed after first login
$is_admin = 1; // Set as administrator

// Check if the email already exists
$email_check = clean_input($email);
$query = "SELECT id FROM teachers WHERE email = '$email_check'";
$result = $conn->query($query);

// Password reset logic
if (isset($_GET['reset'])) {
    $new_password = 'Admin@123'; // You can change this to any new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $update_query = "UPDATE teachers SET password = '$hashed_password' WHERE email = '$email_check' AND is_admin = 1";
    if ($conn->query($update_query)) {
        echo "<p>Success: Password for principal administrator has been reset!</p>";
        echo "<ul><li>Email: $email</li><li>New Password: $new_password</li></ul>";
        echo "<p>Please change this password after logging in.</p>";
    } else {
        echo "<p>Error: Failed to reset password. Database Error: " . $conn->error . "</p>";
    }
    exit;
}

if ($result && $result->num_rows > 0) {
    echo "<p>Error: An account with email '$email' already exists.</p>";
} else {
    // Add the principal as an administrator
    $result = add_teacher($teacher_id, $first_name, $last_name, $email, $password, $is_admin);
    
    if ($result) {
        echo "<p>Success: Principal administrator account created successfully!</p>";
        echo "<p>Principal can login with:</p>";
        echo "<ul>";
        echo "<li>Email: $email</li>";
        echo "<li>Password: $password</li>";
        echo "</ul>";
        echo "<p>Please make sure to change the password after first login.</p>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
    } else {
        echo "<p>Error: Failed to create principal administrator account.</p>";
        echo "<p>Database Error: " . $conn->error . "</p>";
    }
}
?> 