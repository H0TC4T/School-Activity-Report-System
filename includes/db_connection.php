<?php
/**
 * Database Connection File
 */

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "school_activity_system";

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to clean input data
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Function to handle database errors
function db_error($message) {
    global $conn;
    return $message . ": " . $conn->error;
} 