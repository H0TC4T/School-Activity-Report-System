<?php
/**
 * Download Template File
 */

require_once 'includes/excel_functions.php';

// Check if template type is specified
if (!isset($_GET['type'])) {
    die('Template type not specified.');
}

$type = $_GET['type'];

// Create PhpSpreadsheet object
$spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

switch ($type) {
    case 'students':
        // Set up student template
        $sheet->setTitle('Students Import Template');
        
        // Add headers and make them bold
        $sheet->setCellValue('A1', 'student_id');
        $sheet->setCellValue('B1', 'first_name');
        $sheet->setCellValue('C1', 'last_name');
        $sheet->setCellValue('D1', 'class');
        $sheet->setCellValue('E1', 'email');
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        
        // Add sample data
        $sheet->setCellValue('A2', 'S12345');
        $sheet->setCellValue('B2', 'John');
        $sheet->setCellValue('C2', 'Doe');
        $sheet->setCellValue('D2', '10A');
        $sheet->setCellValue('E2', 'john.doe@example.com');
        
        // Auto-size columns
        foreach(range('A','E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Set filename
        $filename = 'student_import_template.xlsx';
        break;
        
    case 'activities':
        // Set up activities template
        $sheet->setTitle('Activities Import Template');
        
        // Add headers and make them bold
        $sheet->setCellValue('A1', 'title');
        $sheet->setCellValue('B1', 'description');
        $sheet->setCellValue('C1', 'activity_type');
        $sheet->setCellValue('D1', 'start_date');
        $sheet->setCellValue('E1', 'end_date');
        $sheet->setCellValue('F1', 'is_public');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        
        // Add sample data
        $sheet->setCellValue('A2', 'Science Fair');
        $sheet->setCellValue('B2', 'Annual Science Fair Competition');
        $sheet->setCellValue('C2', 'academic');
        $sheet->setCellValue('D2', date('Y-m-d'));
        $sheet->setCellValue('E2', date('Y-m-d', strtotime('+1 week')));
        $sheet->setCellValue('F2', '1');
        
        // Auto-size columns
        foreach(range('A','F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Set filename
        $filename = 'activity_import_template.xlsx';
        break;
        
    default:
        die('Invalid template type.');
}

// Add some instructions in a new sheet
$spreadsheet->createSheet();
$spreadsheet->setActiveSheetIndex(1);
$instructions = $spreadsheet->getActiveSheet();
$instructions->setTitle('Instructions');

$instructions->setCellValue('A1', 'Import Template Instructions');
$instructions->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$instructions->setCellValue('A3', 'Required Fields:');
$instructions->getStyle('A3')->getFont()->setBold(true);

if ($type === 'students') {
    $instructions->setCellValue('A4', '- student_id: A unique identifier for the student (required)');
    $instructions->setCellValue('A5', '- first_name: Student\'s first name (required)');
    $instructions->setCellValue('A6', '- last_name: Student\'s last name (required)');
    $instructions->setCellValue('A7', '- class: Student\'s class or grade (optional)');
    $instructions->setCellValue('A8', '- email: Student\'s email address (optional)');
} else {
    $instructions->setCellValue('A4', '- title: The activity title (required)');
    $instructions->setCellValue('A5', '- description: Description of the activity (optional)');
    $instructions->setCellValue('A6', '- activity_type: Type of activity (required, e.g., academic, sports, arts, community, other)');
    $instructions->setCellValue('A7', '- start_date: Activity start date in YYYY-MM-DD format (required)');
    $instructions->setCellValue('A8', '- end_date: Activity end date in YYYY-MM-DD format (optional)');
    $instructions->setCellValue('A9', '- is_public: Whether the activity is public (1) or private (0)');
}

$instructions->setCellValue('A11', 'Instructions:');
$instructions->getStyle('A11')->getFont()->setBold(true);
$instructions->setCellValue('A12', '1. Fill in the data in the first sheet.');
$instructions->setCellValue('A13', '2. Do not remove or modify the column headers.');
$instructions->setCellValue('A14', '3. You can add as many rows as needed.');
$instructions->setCellValue('A15', '4. Save the file and upload it through the import form.');

// Auto-size columns
$instructions->getColumnDimension('A')->setAutoSize(true);

// Set active sheet to the first one
$spreadsheet->setActiveSheetIndex(0);

// Create writer and output file
$writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

// Set headers for file download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Output file to browser
$writer->save('php://output'); 