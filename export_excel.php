<?php
/**
 * Export to Excel
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/excel_functions.php';

// Load PhpSpreadsheet
require_once 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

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
    // Create new spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Report');

    // Set some basic styles
    $titleStyle = [
        'font' => ['bold' => true, 'size' => 16],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
    ];
    
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '4e73df']
        ],
        'font' => ['color' => ['rgb' => 'FFFFFF']],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN
            ]
        ]
    ];

    // Set up the report header
    $sheet->setCellValue('A1', $report['title']);
    $sheet->mergeCells('A1:G1');
    $sheet->getStyle('A1')->applyFromArray($titleStyle);
    
    $sheet->setCellValue('A2', 'Report Description:');
    $sheet->setCellValue('B2', $report['description']);
    $sheet->mergeCells('B2:G2');
    
    $sheet->setCellValue('A3', 'Created By:');
    $sheet->setCellValue('B3', $report['creator_name']);
    
    $sheet->setCellValue('A4', 'Date Generated:');
    $sheet->setCellValue('B4', date('F j, Y', strtotime($report['created_at'])));
    
    $sheet->setCellValue('A5', 'Export Date:');
    $sheet->setCellValue('B5', date('F j, Y H:i:s'));

    // Get the report data
    $report_data = json_decode($report['report_data'], true);
    $row = 7; // Start data from row 7

    // Add new report fields (custom structure)
    if (is_array($report_data)) {
        // Main info
        if (!empty($report_data['title_cn'])) {
            $sheet->setCellValue('A' . $row, 'Chinese Title:');
            $sheet->setCellValue('B' . $row, $report_data['title_cn']);
            $row++;
        }
        if (!empty($report_data['location'])) {
            $sheet->setCellValue('A' . $row, 'Location:');
            $sheet->setCellValue('B' . $row, $report_data['location']);
            $row++;
        }
        if (!empty($report_data['date'])) {
            $sheet->setCellValue('A' . $row, 'Date:');
            $sheet->setCellValue('B' . $row, $report_data['date']);
            $row++;
        }
        if (!empty($report_data['organizer'])) {
            $sheet->setCellValue('A' . $row, 'Organizer:');
            $sheet->setCellValue('B' . $row, implode(", ", $report_data['organizer']));
            $row++;
        }
        if (!empty($report_data['peringkat'])) {
            $sheet->setCellValue('A' . $row, 'Peringkat:');
            $sheet->setCellValue('B' . $row, $report_data['peringkat']);
            $row++;
        }
        if (!empty($report_data['pencapaian'])) {
            $sheet->setCellValue('A' . $row, 'Pencapaian:');
            $sheet->setCellValue('B' . $row, $report_data['pencapaian']);
            $row++;
        }
        if (!empty($report_data['teachers'])) {
            $sheet->setCellValue('A' . $row, 'Teachers:');
            $sheet->setCellValue('B' . $row, implode(", ", $report_data['teachers']));
            $row++;
        }
        // Peserta summary
        if (!empty($report_data['peserta_summary'])) {
            $ps = $report_data['peserta_summary'];
            $summary_parts = [];
            if ($ps['melayu_l'] > 0 || $ps['melayu_p'] > 0) {
                $summary_parts[] = 'Melayu (L: ' . (int)$ps['melayu_l'] . ', P: ' . (int)$ps['melayu_p'] . ')';
            }
            if ($ps['cina_l'] > 0 || $ps['cina_p'] > 0) {
                $summary_parts[] = 'Cina (L: ' . (int)$ps['cina_l'] . ', P: ' . (int)$ps['cina_p'] . ')';
            }
            if ($ps['india_l'] > 0 || $ps['india_p'] > 0) {
                $summary_parts[] = 'India (L: ' . (int)$ps['india_l'] . ', P: ' . (int)$ps['india_p'] . ')';
            }
            if ($ps['lain_l'] > 0 || $ps['lain_p'] > 0) {
                $summary_parts[] = 'Lain-lain (L: ' . (int)$ps['lain_l'] . ', P: ' . (int)$ps['lain_p'] . ')';
            }
            $summary_str = implode(', ', $summary_parts);
            if ($summary_str) {
                $sheet->setCellValue('A' . $row, 'Peserta Summary:');
                $sheet->setCellValue('B' . $row, $summary_str);
                $row++;
            }
        }
        // Participants Table
        if (!empty($report_data['participants'])) {
            $sheet->setCellValue('A' . $row, 'Participants');
            $sheet->getStyle('A' . $row)->applyFromArray(['font' => ['bold' => true, 'size' => 14]]);
            $row++;
            $headers = ['Name', 'Chinese Name', 'Class', 'No. Sek', 'Gender', 'Race', 'Religion', 'Achievement'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . $row, $header);
                $col++;
            }
            $sheet->getStyle('A' . $row . ':' . chr(ord('A') + count($headers) - 1) . $row)->applyFromArray($headerStyle);
            $row++;
            foreach ($report_data['participants'] as $p) {
                $col = 'A';
                $sheet->setCellValue($col++ . $row, $p['name']);
                $sheet->setCellValue($col++ . $row, $p['name_cn']);
                $sheet->setCellValue($col++ . $row, $p['class']);
                $sheet->setCellValue($col++ . $row, $p['no']);
                $sheet->setCellValue($col++ . $row, $p['gender']);
                $sheet->setCellValue($col++ . $row, $p['race']);
                $sheet->setCellValue($col++ . $row, $p['religion']);
                $sheet->setCellValue($col++ . $row, $p['achievement']);
                $row++;
            }
            $row++;
        }
        // Objektif
        if (!empty($report_data['objektif'])) {
            $sheet->setCellValue('A' . $row, 'Objektif:');
            $row++;
            foreach ($report_data['objektif'] as $o) {
                $sheet->setCellValue('A' . $row, '- ' . $o);
                $row++;
            }
            $row++;
        }
        // Kandungan
        if (!empty($report_data['kandungan'])) {
            $sheet->setCellValue('A' . $row, 'Kandungan:');
            $row++;
            foreach ($report_data['kandungan'] as $k) {
                $sheet->setCellValue('A' . $row, '- ' . $k);
                $row++;
            }
            $row++;
        }
        // Penambahbaikan
        if (!empty($report_data['penambahbaikan'])) {
            $sheet->setCellValue('A' . $row, 'Penambahbaikan / Tindakan Susulan:');
            $row++;
            foreach ($report_data['penambahbaikan'] as $pb) {
                $sheet->setCellValue('A' . $row, '- ' . $pb);
                $row++;
            }
            $row++;
        }
    }

    // Add report content based on the report data
    if (isset($report_data['activities']) && !empty($report_data['activities'])) {
        $sheet->setCellValue('A' . $row, 'Activities');
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14]
        ]);
        $row++;

        // Headers
        $sheet->setCellValue('A' . $row, 'Title');
        $sheet->setCellValue('B' . $row, 'Type');
        $sheet->setCellValue('C' . $row, 'Date');
        $sheet->setCellValue('D' . $row, 'Teacher');
        $sheet->setCellValue('E' . $row, 'Status');
        $sheet->getStyle('A' . $row . ':E' . $row)->applyFromArray($headerStyle);
        $row++;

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

            $sheet->setCellValue('A' . $row, $activity['title']);
            $sheet->setCellValue('B' . $row, $activity['activity_type']);
            $sheet->setCellValue('C' . $row, format_date($activity['start_date']));
            $sheet->setCellValue('D' . $row, $activity['teacher_name']);
            $sheet->setCellValue('E' . $row, $status);
            $row++;
        }
        
        // Add some space after the table
        $row += 2;
    }

    // Add student participation if available
    if (isset($report_data['students']) && !empty($report_data['students'])) {
        $sheet->setCellValue('A' . $row, 'Student Participation');
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14]
        ]);
        $row++;

        // Headers
        $sheet->setCellValue('A' . $row, 'Student ID');
        $sheet->setCellValue('B' . $row, 'First Name');
        $sheet->setCellValue('C' . $row, 'Last Name');
        $sheet->setCellValue('D' . $row, 'Class');
        $sheet->setCellValue('E' . $row, 'Activity');
        $sheet->setCellValue('F' . $row, 'Remarks');
        $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($headerStyle);
        $row++;

        foreach ($report_data['students'] as $student) {
            $sheet->setCellValue('A' . $row, $student['student_id']);
            $sheet->setCellValue('B' . $row, $student['first_name']);
            $sheet->setCellValue('C' . $row, $student['last_name']);
            $sheet->setCellValue('D' . $row, $student['class']);
            $sheet->setCellValue('E' . $row, $student['activity_title'] ?? '');
            $sheet->setCellValue('F' . $row, $student['remarks'] ?? '');
            $row++;
        }
        
        // Add some space after the table
        $row += 2;
    }
    
    // Add analytics section if available
    if (isset($report_data['analytics'])) {
        $sheet->setCellValue('A' . $row, 'Analytics');
        $sheet->mergeCells('A' . $row . ':B' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14]
        ]);
        $row++;

        if (isset($report_data['analytics']['total_activities'])) {
            $sheet->setCellValue('A' . $row, 'Total Activities:');
            $sheet->setCellValue('B' . $row, (int)$report_data['analytics']['total_activities']);
            $row++;
        }
        
        if (isset($report_data['analytics']['total_students'])) {
            $sheet->setCellValue('A' . $row, 'Total Students:');
            $sheet->setCellValue('B' . $row, (int)$report_data['analytics']['total_students']);
            $row++;
        }
        
        if (isset($report_data['analytics']['activities_by_type']) && !empty($report_data['analytics']['activities_by_type'])) {
            $row++;
            $sheet->setCellValue('A' . $row, 'Activities by Type:');
            $sheet->getStyle('A' . $row)->applyFromArray(['font' => ['bold' => true]]);
            $row++;
            
            $sheet->setCellValue('A' . $row, 'Type');
            $sheet->setCellValue('B' . $row, 'Count');
            $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($headerStyle);
            $row++;
            
            foreach ($report_data['analytics']['activities_by_type'] as $type => $count) {
                $sheet->setCellValue('A' . $row, $type);
                $sheet->setCellValue('B' . $row, (int)$count);
                $row++;
            }
        }
        
        $row += 2;
    }

    // Add table data if available
    if (isset($report_data['table_data']) && !empty($report_data['table_data'])) {
        $sheet->setCellValue('A' . $row, 'Table Data');
        $sheet->mergeCells('A' . $row . ':G' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14]
        ]);
        $row++;
        
        // Headers
        if (isset($report_data['headers']) && is_array($report_data['headers'])) {
            $col = 'A';
            foreach ($report_data['headers'] as $header) {
                $sheet->setCellValue($col . $row, $header);
                $col++;
            }
            $lastCol = --$col;
            $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray($headerStyle);
            $row++;
            
            // Data rows
            foreach ($report_data['table_data'] as $dataRow) {
                $col = 'A';
                foreach ($dataRow as $value) {
                    $sheet->setCellValue($col . $row, $value);
                    $col++;
                }
                $row++;
            }
        }
    }
    
    // Add notes if available
    if (isset($report_data['notes']) && !empty($report_data['notes'])) {
        $row += 2;
        $sheet->setCellValue('A' . $row, 'Notes:');
        $sheet->getStyle('A' . $row)->applyFromArray(['font' => ['bold' => true]]);
        $row++;
        
        $sheet->setCellValue('A' . $row, $report_data['notes']);
        $sheet->mergeCells('A' . $row . ':G' . $row);
    }

    // Auto-size all columns
    foreach (range('A', 'G') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Set the content type
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="report_' . $report_id . '_' . date('YmdHis') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    // Save the file to PHP output
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
    
} catch (Exception $e) {
    $_SESSION['flash_message'] = 'Error generating Excel file: ' . $e->getMessage();
    $_SESSION['flash_type'] = 'danger';
    header('Location: reports.php?action=view&id=' . $report_id);
    exit;
} 