<?php
/**
 * Chart Data via AJAX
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
$response = [
    'labels' => [],
    'values' => []
];

// Get the requested chart type
$chart_type = isset($_GET['chart']) ? $_GET['chart'] : '';

switch ($chart_type) {
    case 'activity_types':
        // Get activity types and counts
        $query = "SELECT activity_type, COUNT(*) as count FROM activities GROUP BY activity_type";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $activity_types = get_activity_types();
            
            while ($row = $result->fetch_assoc()) {
                $type = $row['activity_type'];
                $count = $row['count'];
                
                // Use the display name if available, otherwise use the type key
                $label = isset($activity_types[$type]) ? $activity_types[$type] : $type;
                
                $response['labels'][] = $label;
                $response['values'][] = (int)$count;
            }
        }
        break;
        
    case 'monthly_activities':
        // Get current year
        $year = date('Y');
        
        // Get monthly activity counts for current year
        $query = "SELECT MONTH(start_date) as month, COUNT(*) as count 
                  FROM activities 
                  WHERE YEAR(start_date) = $year 
                  GROUP BY MONTH(start_date)";
        $result = $conn->query($query);
        
        // Initialize all months with 0
        $months = [
            'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
            'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
        ];
        $counts = array_fill(0, 12, 0);
        
        // Fill in the actual counts
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $month_index = (int)$row['month'] - 1; // Convert to 0-based index
                $counts[$month_index] = (int)$row['count'];
            }
        }
        
        $response['labels'] = $months;
        $response['values'] = $counts;
        break;
        
    case 'student_participation':
        // Get participation counts for top students
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        
        $query = "SELECT s.student_id, CONCAT(s.first_name, ' ', s.last_name) as name, COUNT(ap.id) as count
                  FROM students s
                  JOIN activity_participants ap ON s.id = ap.student_id
                  GROUP BY s.id
                  ORDER BY count DESC
                  LIMIT $limit";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $response['labels'][] = $row['name'] . ' (' . $row['student_id'] . ')';
                $response['values'][] = (int)$row['count'];
            }
        }
        break;
        
    case 'teacher_activities':
        // Get activity counts by teacher
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        
        $query = "SELECT CONCAT(t.first_name, ' ', t.last_name) as name, COUNT(a.id) as count
                  FROM teachers t
                  JOIN activities a ON t.id = a.teacher_id
                  GROUP BY t.id
                  ORDER BY count DESC
                  LIMIT $limit";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $response['labels'][] = $row['name'];
                $response['values'][] = (int)$row['count'];
            }
        }
        break;
        
    default:
        $response = ['error' => 'Invalid chart type'];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response); 