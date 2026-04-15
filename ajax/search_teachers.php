<?php
// AJAX: Return all teachers for autocomplete and browse modal
require_once '../includes/db_connection.php';
require_once '../includes/auth.php';

if (!is_logged_in()) {
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$teachers = [];
$search_term = isset($_GET['term']) ? trim($_GET['term']) : '';

// Build query
if ($search_term !== '') {
    $search_term = $conn->real_escape_string($search_term);
    $where = "WHERE CONCAT(first_name, ' ', last_name) LIKE '%$search_term%' OR first_name LIKE '%$search_term%' OR last_name LIKE '%$search_term%' OR email LIKE '%$search_term%'";
} else {
    $where = '';
}

$query = "SELECT id, teacher_id, CONCAT(first_name, ' ', last_name) AS name, email FROM teachers $where ORDER BY first_name, last_name LIMIT 30";
$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $teachers[] = [
            'id' => $row['id'],
            'teacher_id' => $row['teacher_id'],
            'name' => $row['name'],
            'email' => $row['email']
        ];
    }
}
header('Content-Type: application/json');
echo json_encode($teachers); 