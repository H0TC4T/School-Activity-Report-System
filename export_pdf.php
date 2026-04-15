<?php
/**
 * Export to PDF
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/excel_functions.php';

// Require user to be logged in
require_login();

// Check if we have a valid report ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_message'] = 'Invalid report ID.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: reports.php');
    exit;
}

$report_id = (int)$_GET['id'];

// Get report details
$report = get_report($report_id);

// Check if report exists
if (!$report) {
    $_SESSION['flash_message'] = 'Report not found.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: reports.php');
    exit;
}

// Check if user has access to this report
if (!$report['is_public'] && $report['created_by'] != get_current_user_id() && !is_admin()) {
    $_SESSION['flash_message'] = 'You do not have permission to access this report.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: reports.php');
    exit;
}

try {
    // Load TCPDF library
    require_once 'vendor/tecnickcom/tcpdf/tcpdf.php';

    // Create new PDF document
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator('School Activity Report System');
    $pdf->SetAuthor($report['creator_name']);
    $pdf->SetTitle($report['title']);
    $pdf->SetSubject('Activity Report');

    // Remove header and footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    // Set default monospaced font
    $pdf->SetDefaultMonospacedFont('courier');

    // Set margins
    $pdf->SetMargins(15, 15, 15);

    // Set auto page breaks
    $pdf->SetAutoPageBreak(true, 15);

    // Set image scale factor
    $pdf->setImageScale(1.25);

    // Set font
    $pdf->SetFont('helvetica', '', 12);

    // Add a page
    $pdf->AddPage('L');

    // Get the report data
    $report_data = json_decode($report['report_data'], true);

    // Prepare HTML content for the PDF
    $html = '
    <style>
        .report-title {
            font-size: 24pt;
            font-weight: bold;
            color: #4e73df;
            text-align: center;
            margin-bottom: 20px;
        }
        .report-subtitle {
            font-size: 14pt;
            color: #555;
            text-align: center;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 16pt;
            font-weight: bold;
            color: #36b9cc;
            margin-top: 15px;
            margin-bottom: 10px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }
        .content-box {
            background-color: #f8f9fc;
            border: 1px solid #e3e6f0;
            padding: 10px;
            margin-bottom: 15px;
        }
        .info-item {
            margin-bottom: 5px;
        }
        .info-label {
            font-weight: bold;
            color: #5a5c69;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table th {
            background-color: #4e73df;
            color: white;
            font-weight: bold;
            text-align: left;
            padding: 8px;
        }
        table td {
            padding: 8px;
            border-bottom: 1px solid #e3e6f0;
        }
        table tr:nth-child(even) {
            background-color: #f8f9fc;
        }
    </style>
    
    <div class="report-title">' . htmlspecialchars($report['title']) . '</div>
    <div class="report-subtitle">' . htmlspecialchars($report['description']) . '</div>
    
    <div class="info-item"><span class="info-label">Created By:</span> ' . htmlspecialchars($report['creator_name']) . '</div>
    <div class="info-item"><span class="info-label">Date Generated:</span> ' . date('F j, Y', strtotime($report['created_at'])) . '</div>
    ';
    
    // Add report content based on the report data
    if (isset($report_data['activities']) && !empty($report_data['activities'])) {
        $html .= '<div class="section-title">Activities</div>';
        $html .= '<table>';
        $html .= '<tr><th>Title</th><th>Type</th><th>Date</th><th>Teacher</th><th>Status</th></tr>';
        
        foreach ($report_data['activities'] as $activity) {
            // Determine activity status
            $today = date('Y-m-d');
            $status = '';
            
            if ($activity['end_date'] && $activity['end_date'] < $today) {
                $status = 'Completed';
            } elseif ($activity['start_date'] > $today) {
                $status = 'Upcoming';
            } else {
                $status = 'Active';
            }
            
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($activity['title']) . '</td>';
            $html .= '<td>' . htmlspecialchars($activity['activity_type']) . '</td>';
            $html .= '<td>' . format_date($activity['start_date']) . '</td>';
            $html .= '<td>' . htmlspecialchars($activity['teacher_name']) . '</td>';
            $html .= '<td>' . $status . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
    }
    
    // Add student participation if available
    if (isset($report_data['student_participation']) && !empty($report_data['student_participation'])) {
        $html .= '<div class="section-title">Student Participation</div>';
        $html .= '<table>';
        $html .= '<tr><th>Student ID</th><th>Name</th><th>Class</th><th>Activities</th></tr>';
        
        foreach ($report_data['student_participation'] as $student) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($student['student_id']) . '</td>';
            $html .= '<td>' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($student['class']) . '</td>';
            $html .= '<td>' . (int)$student['activity_count'] . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
    }
    
    // Add analytics if available
    if (isset($report_data['analytics'])) {
        $html .= '<div class="section-title">Analytics</div>';
        $html .= '<div class="content-box">';
        
        if (isset($report_data['analytics']['total_activities'])) {
            $html .= '<div class="info-item"><span class="info-label">Total Activities:</span> ' . (int)$report_data['analytics']['total_activities'] . '</div>';
        }
        
        if (isset($report_data['analytics']['total_students'])) {
            $html .= '<div class="info-item"><span class="info-label">Total Students:</span> ' . (int)$report_data['analytics']['total_students'] . '</div>';
        }
        
        if (isset($report_data['analytics']['activities_by_type']) && !empty($report_data['analytics']['activities_by_type'])) {
            $html .= '<div class="info-item"><span class="info-label">Activities by Type:</span></div>';
            $html .= '<ul>';
            
            foreach ($report_data['analytics']['activities_by_type'] as $type => $count) {
                $html .= '<li>' . htmlspecialchars($type) . ': ' . (int)$count . '</li>';
            }
            
            $html .= '</ul>';
        }
        
        $html .= '</div>';
    }
    
    // Add any notes if available
    if (isset($report_data['notes'])) {
        $html .= '<div class="section-title">Notes</div>';
        $html .= '<div class="content-box">' . nl2br(htmlspecialchars($report_data['notes'])) . '</div>';
    }
    
    // Add disclaimer
    $html .= '<div style="font-size: 9pt; text-align: center; color: #666; margin-top: 20px;">
        This report was generated by the School Activity Report System on ' . date('F j, Y') . '.<br>
        For internal use only.
    </div>';

    // Output the HTML content
    $pdf->writeHTML($html, true, false, true, false, '');

    // Close and output PDF document
    $pdf_file_name = 'report_' . $report_id . '_' . date('YmdHis') . '.pdf';
    $pdf->Output($pdf_file_name, 'D'); // D = download, I = inline
    exit;
    
} catch (Exception $e) {
    $_SESSION['flash_message'] = 'Error generating PDF: ' . $e->getMessage();
    $_SESSION['flash_type'] = 'danger';
    header('Location: view_report.php?id=' . $report_id);
    exit;
} 