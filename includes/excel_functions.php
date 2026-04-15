<?php
/**
 * Excel Import/Export Functions
 * 
 * Note: Before using these functions, you need to install PHPSpreadsheet library:
 * - Run: composer require phpoffice/phpspreadsheet
 */

// Include autoloader if not already included
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Import students from Excel file
 * 
 * @param string $file_path Path to the uploaded Excel file
 * @return array Array with status and results/error message
 */
function import_students_from_excel($file_path) {
    global $conn;
    
    try {
        // Load the spreadsheet
        $spreadsheet = IOFactory::load($file_path);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        // Skip header row
        $header = array_shift($rows);
        
        // Validate required columns exist
        $required_columns = array('student_id', 'first_name', 'last_name');
        $column_indexes = array();
        
        // Find indexes for required columns
        foreach ($required_columns as $column) {
            $index = array_search(strtolower($column), array_map('strtolower', $header));
            if ($index === false) {
                return array(
                    'status' => 'error',
                    'message' => "Required column '$column' not found in Excel file."
                );
            }
            $column_indexes[$column] = $index;
        }
        
        // Optional columns
        $optional_columns = array('class', 'email');
        foreach ($optional_columns as $column) {
            $index = array_search(strtolower($column), array_map('strtolower', $header));
            $column_indexes[$column] = ($index !== false) ? $index : null;
        }
        
        // Process each row and insert students
        $imported_count = 0;
        $skipped_count = 0;
        $errors = array();
        
        foreach ($rows as $row_index => $row) {
            // Skip empty rows
            if (empty($row[$column_indexes['student_id']]) || 
                empty($row[$column_indexes['first_name']]) || 
                empty($row[$column_indexes['last_name']])) {
                continue;
            }
            
            $student_id = clean_input($row[$column_indexes['student_id']]);
            $first_name = clean_input($row[$column_indexes['first_name']]);
            $last_name = clean_input($row[$column_indexes['last_name']]);
            $class = ($column_indexes['class'] !== null && !empty($row[$column_indexes['class']])) ? 
                     clean_input($row[$column_indexes['class']]) : '';
            $email = ($column_indexes['email'] !== null && !empty($row[$column_indexes['email']])) ? 
                    clean_input($row[$column_indexes['email']]) : '';
            
            // Check if student already exists
            $check_query = "SELECT id FROM students WHERE student_id = '$student_id'";
            $result = $conn->query($check_query);
            
            if ($result && $result->num_rows > 0) {
                // Update existing student
                $update_query = "UPDATE students SET 
                                first_name = '$first_name',
                                last_name = '$last_name',
                                class = '$class',
                                email = '$email'
                                WHERE student_id = '$student_id'";
                                
                if ($conn->query($update_query)) {
                    $imported_count++;
                } else {
                    $errors[] = "Failed to update student $student_id: " . $conn->error;
                }
            } else {
                // Insert new student
                $insert_query = "INSERT INTO students (student_id, first_name, last_name, class, email) 
                                VALUES ('$student_id', '$first_name', '$last_name', '$class', '$email')";
                                
                if ($conn->query($insert_query)) {
                    $imported_count++;
                } else {
                    $errors[] = "Failed to insert student $student_id: " . $conn->error;
                }
            }
        }
        
        $result = array(
            'status' => 'success',
            'imported' => $imported_count,
            'skipped' => $skipped_count
        );
        
        if (!empty($errors)) {
            $result['errors'] = $errors;
        }
        
        return $result;
        
    } catch (Exception $e) {
        return array(
            'status' => 'error',
            'message' => 'Error reading Excel file: ' . $e->getMessage()
        );
    }
}

/**
 * Export students to Excel file
 * 
 * @param array $students Array of student data
 * @param string $file_path Path to save the Excel file
 * @return array Array with status and file path or error message
 */
function export_students_to_excel($students, $file_path = null) {
    try {
        // Create new spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set column headers
        $sheet->setCellValue('A1', 'Student ID');
        $sheet->setCellValue('B1', 'First Name');
        $sheet->setCellValue('C1', 'Last Name');
        $sheet->setCellValue('D1', 'Class');
        $sheet->setCellValue('E1', 'Email');
        
        // Bold the header row
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        
        // Populate data
        $row = 2;
        foreach ($students as $student) {
            $sheet->setCellValue('A' . $row, $student['student_id']);
            $sheet->setCellValue('B' . $row, $student['first_name']);
            $sheet->setCellValue('C' . $row, $student['last_name']);
            $sheet->setCellValue('D' . $row, $student['class']);
            $sheet->setCellValue('E' . $row, $student['email']);
            $row++;
        }
        
        // Auto-size columns
        foreach(range('A','E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Generate file path if not provided
        if (empty($file_path)) {
            $file_path = __DIR__ . '/../uploads/students_export_' . date('Y-m-d_His') . '.xlsx';
        }
        
        // Save file
        $writer = new Xlsx($spreadsheet);
        $writer->save($file_path);
        
        return array(
            'status' => 'success',
            'file_path' => $file_path
        );
        
    } catch (Exception $e) {
        return array(
            'status' => 'error',
            'message' => 'Error exporting to Excel: ' . $e->getMessage()
        );
    }
}

/**
 * Export activity report to Excel
 * 
 * @param array $activity Activity data
 * @param array $students Students in the activity
 * @param string $file_path Path to save the Excel file
 * @return array Array with status and file path or error message
 */
function export_activity_report_to_excel($activity, $students, $file_path = null) {
    try {
        // Create new spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Activity Report');
        
        // Set activity details
        $sheet->setCellValue('A1', 'Activity Report');
        $sheet->setCellValue('A3', 'Title:');
        $sheet->setCellValue('B3', $activity['title']);
        $sheet->setCellValue('A4', 'Type:');
        $sheet->setCellValue('B4', $activity['activity_type']);
        $sheet->setCellValue('A5', 'Date:');
        $sheet->setCellValue('B5', format_date($activity['start_date']) . 
                             ($activity['end_date'] ? ' - ' . format_date($activity['end_date']) : ''));
        $sheet->setCellValue('A6', 'Teacher:');
        $sheet->setCellValue('B6', $activity['teacher_name']);
        
        // Format headers
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A3:A6')->getFont()->setBold(true);
        
        // Students list header
        $sheet->setCellValue('A8', 'Student ID');
        $sheet->setCellValue('B8', 'First Name');
        $sheet->setCellValue('C8', 'Last Name');
        $sheet->setCellValue('D8', 'Class');
        $sheet->setCellValue('E8', 'Remarks');
        $sheet->getStyle('A8:E8')->getFont()->setBold(true);
        
        // Populate students
        $row = 9;
        foreach ($students as $student) {
            $sheet->setCellValue('A' . $row, $student['student_id']);
            $sheet->setCellValue('B' . $row, $student['first_name']);
            $sheet->setCellValue('C' . $row, $student['last_name']);
            $sheet->setCellValue('D' . $row, $student['class']);
            $sheet->setCellValue('E' . $row, $student['remarks']);
            $row++;
        }
        
        // Auto-size columns
        foreach(range('A','E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Generate file path if not provided
        if (empty($file_path)) {
            $safe_title = preg_replace('/[^a-z0-9]+/i', '_', strtolower($activity['title']));
            $file_path = __DIR__ . '/../uploads/activity_report_' . $safe_title . '_' . date('Y-m-d_His') . '.xlsx';
        }
        
        // Save file
        $writer = new Xlsx($spreadsheet);
        $writer->save($file_path);
        
        return array(
            'status' => 'success',
            'file_path' => $file_path
        );
        
    } catch (Exception $e) {
        return array(
            'status' => 'error',
            'message' => 'Error exporting to Excel: ' . $e->getMessage()
        );
    }
}

/**
 * Export activities to PDF (PPT style)
 * 
 * @param array $activities Array of activities
 * @param string $title Title for the PDF
 * @param string $file_path Path to save the PDF file
 * @return array Array with status and file path or error message
 */
function export_activities_to_pdf($activities, $title, $file_path = null) {
    // This function would use a PDF library like TCPDF or FPDF
    // For simplicity, here's a placeholder implementation
    
    try {
        // Implement PDF export using TCPDF (you would need to install TCPDF library)
        // Example implementation would go here...
        
        // For now, return a mock success response
        if (empty($file_path)) {
            $safe_title = preg_replace('/[^a-z0-9]+/i', '_', strtolower($title));
            $file_path = __DIR__ . '/../uploads/activities_report_' . $safe_title . '_' . date('Y-m-d_His') . '.pdf';
        }
        
        // Note: In a real implementation, you would generate the PDF here
        
        return array(
            'status' => 'info',
            'message' => 'PDF export functionality requires TCPDF library. Please install it using composer.',
            'file_path' => $file_path
        );
        
    } catch (Exception $e) {
        return array(
            'status' => 'error',
            'message' => 'Error exporting to PDF: ' . $e->getMessage()
        );
    }
} 