<?php
/**
 * Preview Report Data via AJAX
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
$response = [];

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

// Get report type and other parameters
$report_type = isset($_POST['report_type']) ? $_POST['report_type'] : '';

if (empty($report_type)) {
    echo json_encode(['error' => 'Report type is required']);
    exit;
}

// Process report data based on type
switch ($report_type) {
    case 'activity_types':
    case 'monthly_activities':
    case 'student_participation':
    case 'teacher_activities':
        $chart_type = isset($_POST['chart_type']) ? $_POST['chart_type'] : 'bar';
        
        // Get data from chart data endpoint
        $url = "chart_data.php?chart=$report_type";
        if ($report_type === 'student_participation' || $report_type === 'teacher_activities') {
            $limit = isset($_POST['data_limit']) ? (int)$_POST['data_limit'] : 10;
            $url .= "&limit=$limit";
        }
        
        // Call the chart data endpoint
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
        $response_data = curl_exec($ch);
        curl_close($ch);
        
        if ($response_data) {
            $chart_data = json_decode($response_data, true);
            if (!isset($chart_data['error'])) {
                $response['chart'] = [
                    'type' => $chart_type,
                    'data' => $chart_data,
                    'title' => $report_type
                ];
            } else {
                $response['error'] = 'Error getting chart data: ' . $chart_data['error'];
            }
        } else {
            $response['error'] = 'Error getting chart data from server';
        }
        break;
        
    case 'activity_list':
        // Get activity filters
        $filter_month = isset($_POST['filter_month']) ? (int)$_POST['filter_month'] : 0;
        $filter_type = isset($_POST['filter_type']) ? $_POST['filter_type'] : '';
        $filter_teacher = isset($_POST['filter_teacher']) ? (int)$_POST['filter_teacher'] : 0;
        $order_by = isset($_POST['order_by']) ? $_POST['order_by'] : 'date_desc';
        
        $filters = array();
        if ($filter_month > 0) {
            $filters['month'] = $filter_month;
        }
        if (!empty($filter_type)) {
            $filters['type'] = $filter_type;
        }
        if ($filter_teacher > 0) {
            $filters['teacher_id'] = $filter_teacher;
        }
        $filters['order_by'] = $order_by;
        
        // Get activities based on filters
        $activities = get_activities($filters);
        
        if (!empty($activities)) {
            // Convert activities to table format
            $headers = ['Title', 'Type', 'Start Date', 'End Date', 'Teacher'];
            $table_data = [];
            
            foreach ($activities as $activity) {
                $table_data[] = [
                    $activity['title'],
                    $activity['activity_type'],
                    format_date($activity['start_date']),
                    format_date($activity['end_date']),
                    $activity['teacher_name']
                ];
            }
            
            $response['table'] = [
                'headers' => $headers,
                'data' => $table_data
            ];
        } else {
            $response['error'] = 'No activities found with the selected filters';
        }
        break;
        
    case 'student_activity':
        // Get student activity data
        $student_id = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
        
        if ($student_id > 0) {
            $query = "SELECT s.*, COUNT(ap.id) as activity_count
                      FROM students s
                      LEFT JOIN activity_participants ap ON s.id = ap.student_id
                      WHERE s.id = $student_id
                      GROUP BY s.id";
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                $student = $result->fetch_assoc();
                
                // Get student's activities
                $query = "SELECT a.title, a.activity_type, a.start_date, a.end_date, 
                          CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
                          ap.participation_date, ap.remarks
                          FROM activity_participants ap
                          JOIN activities a ON ap.activity_id = a.id
                          JOIN teachers t ON a.teacher_id = t.id
                          WHERE ap.student_id = $student_id
                          ORDER BY a.start_date DESC";
                $result = $conn->query($query);
                
                $activities = [];
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $activities[] = $row;
                    }
                }
                
                // Convert activities to table format
                $headers = ['Activity', 'Type', 'Date', 'Teacher', 'Remarks'];
                $table_data = [];
                
                foreach ($activities as $activity) {
                    $table_data[] = [
                        $activity['title'],
                        $activity['activity_type'],
                        format_date($activity['start_date']),
                        $activity['teacher_name'],
                        $activity['remarks']
                    ];
                }
                
                $response['student_info'] = [
                    'id' => $student['id'],
                    'name' => $student['first_name'] . ' ' . $student['last_name'],
                    'student_id' => $student['student_id'],
                    'class' => $student['class'],
                    'activity_count' => $student['activity_count']
                ];
                
                $response['table'] = [
                    'headers' => $headers,
                    'data' => $table_data
                ];
            } else {
                $response['error'] = 'Student not found';
            }
        } else {
            $response['error'] = 'Student ID is required';
        }
        break;
        
    default:
        $response['error'] = 'Invalid report type';
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response); 