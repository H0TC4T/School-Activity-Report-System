<?php
/**
 * Toggle Report Visibility via AJAX
 */

// Include necessary files
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Initialize response array
$response = [
    'status' => 'error',
    'message' => 'An error occurred'
];

// Check if user is logged in
if (!is_logged_in()) {
    $response['message'] = 'Authentication required';
    echo json_encode($response);
    exit;
}

// Check if required parameters are set
if (!isset($_POST['report_id']) || !isset($_POST['is_public'])) {
    $response['message'] = 'Missing required parameters';
    echo json_encode($response);
    exit;
}

$report_id = (int)$_POST['report_id'];
$is_public = (int)$_POST['is_public'];

// Check if report exists and user has permission to modify it
$query = "SELECT * FROM reports WHERE id = $report_id";
$result = $conn->query($query);

if (!$result || $result->num_rows === 0) {
    $response['message'] = 'Report not found';
    echo json_encode($response);
    exit;
}

$report = $result->fetch_assoc();

// Check if user is the report creator or an admin
if ($report['created_by'] != get_current_user_id() && !is_admin()) {
    $response['message'] = 'You do not have permission to modify this report';
    echo json_encode($response);
    exit;
}

// Update the report visibility
$update_query = "UPDATE reports SET is_public = $is_public WHERE id = $report_id";
$update_result = $conn->query($update_query);

if ($update_result) {
    $response = [
        'status' => 'success',
        'message' => 'Report visibility updated successfully',
        'is_public' => (bool)$is_public
    ];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response); 