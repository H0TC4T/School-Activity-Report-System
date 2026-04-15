<?php
/**
 * Preview Excel Import Data via AJAX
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

// Check if file is uploaded
if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    echo '<div class="alert alert-danger">No file uploaded or error during upload.</div>';
    exit;
}

// Check file extension
$file_info = pathinfo($_FILES['excel_file']['name']);
$ext = strtolower($file_info['extension']);

if ($ext !== 'xlsx' && $ext !== 'xls') {
    echo '<div class="alert alert-danger">Invalid file format. Please upload an Excel file (.xlsx or .xls).</div>';
    exit;
}

// Create temporary upload directory if it doesn't exist
if (!is_dir('../uploads/temp')) {
    mkdir('../uploads/temp', 0755, true);
}

// Generate a unique filename
$target_file = '../uploads/temp/preview_' . date('YmdHis') . '.' . $ext;

// Move uploaded file to target location
if (!move_uploaded_file($_FILES['excel_file']['tmp_name'], $target_file)) {
    echo '<div class="alert alert-danger">Error moving uploaded file.</div>';
    exit;
}

try {
    // Load the spreadsheet
    require_once '../vendor/autoload.php';

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($target_file);
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();
    
    // Remove the temporary file
    unlink($target_file);
    
    // Check if there's data
    if (count($rows) <= 1) {
        echo '<div class="alert alert-warning">The Excel file appears to be empty or only contains headers.</div>';
        exit;
    }
    
    // Extract headers
    $headers = array_shift($rows);
    
    // Check required columns
    $required_columns = array('student_id', 'first_name', 'last_name');
    $missing_columns = array();
    
    foreach ($required_columns as $column) {
        if (!in_array(strtolower($column), array_map('strtolower', $headers))) {
            $missing_columns[] = $column;
        }
    }
    
    if (!empty($missing_columns)) {
        echo '<div class="alert alert-danger">';
        echo '<strong>Missing required columns:</strong> ' . implode(', ', $missing_columns);
        echo '</div>';
        exit;
    }
    
    // Display preview table
    echo '<h5>Data Preview</h5>';
    echo '<p>Showing first 10 rows of ' . count($rows) . ' total rows.</p>';
    
    echo '<div class="table-responsive">';
    echo '<table class="table table-bordered table-hover">';
    
    // Headers
    echo '<thead><tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr></thead>';
    
    // Preview rows (first 10)
    echo '<tbody>';
    $preview_rows = array_slice($rows, 0, min(10, count($rows)));
    
    foreach ($preview_rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</div>';
    
    if (count($rows) > 10) {
        echo '<p class="text-muted">' . (count($rows) - 10) . ' more rows not shown in preview.</p>';
    }
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error processing Excel file: ' . $e->getMessage() . '</div>';
} 