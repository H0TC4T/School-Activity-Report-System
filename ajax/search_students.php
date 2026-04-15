<?php
/**
 * Search Students via AJAX
 */

// Include necessary files
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

// Initialize response array
$students = [];

// Get search term
$search_term = isset($_GET['term']) ? trim($_GET['term']) : '';

if (empty($search_term) || strlen($search_term) < 2) {
    echo json_encode($students);
    exit;
}

// Clean the search term
$search_term = clean_input($search_term);

// Build the query
$query = "SELECT id, student_id, first_name, last_name, class, email, gender, race, religion, chinese_name 
          FROM students 
          WHERE student_id LIKE '%$search_term%' 
          OR first_name LIKE '%$search_term%' 
          OR last_name LIKE '%$search_term%'
          OR CONCAT(first_name, ' ', last_name) LIKE '%$search_term%'
          ORDER BY last_name, first_name
          LIMIT 10";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $students[] = [
            'id' => $row['id'],
            'student_id' => $row['student_id'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'class' => $row['class'],
            'email' => $row['email'],
            'gender' => $row['gender'],
            'race' => $row['race'],
            'religion' => $row['religion'],
            'chinese_name' => $row['chinese_name']
        ];
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($students); 