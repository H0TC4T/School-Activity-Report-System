<?php
/**
 * Import Students Page
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/excel_functions.php';

// Require user to be logged in
require_login();

// Handle form submission
$import_result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    // Check if file is uploaded correctly
    if ($_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        // Check file extension
        $file_info = pathinfo($_FILES['excel_file']['name']);
        $ext = strtolower($file_info['extension']);
        
        if ($ext === 'xlsx' || $ext === 'xls') {
            // Create uploads directory if it doesn't exist
            if (!is_dir('uploads')) {
                mkdir('uploads', 0755, true);
            }
            
            // Generate a unique filename
            $target_file = 'uploads/import_' . date('YmdHis') . '.' . $ext;
            
            // Move uploaded file to target location
            if (move_uploaded_file($_FILES['excel_file']['tmp_name'], $target_file)) {
                // Process the Excel file
                $import_result = import_students_from_excel($target_file);
                
                if ($import_result['status'] === 'success') {
                    // Set success message
                    $_SESSION['flash_message'] = 'Successfully imported ' . $import_result['imported'] . ' students.';
                    $_SESSION['flash_type'] = 'success';
                } else {
                    // Set error message
                    $_SESSION['flash_message'] = 'Error importing students: ' . $import_result['message'];
                    $_SESSION['flash_type'] = 'danger';
                }
            } else {
                $_SESSION['flash_message'] = 'Error uploading file.';
                $_SESSION['flash_type'] = 'danger';
            }
        } else {
            $_SESSION['flash_message'] = 'Invalid file format. Please upload an Excel file (.xlsx or .xls).';
            $_SESSION['flash_type'] = 'danger';
        }
    } else {
        $_SESSION['flash_message'] = 'Error uploading file: ' . $_FILES['excel_file']['error'];
        $_SESSION['flash_type'] = 'danger';
    }
}

// Set page title and header
$page_title = 'Import Students';
$page_header = 'Import Students from Excel';

// Include header
include 'includes/header.php';
?>

<div class="row">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Import Students</h5>
            </div>
            <div class="card-body">
                <p>Upload an Excel file (.xlsx or .xls) containing student information. The file must have the following columns:</p>
                
                <div class="alert alert-info">
                    <h6 class="alert-heading">Required Columns:</h6>
                    <ul class="mb-0">
                        <li><strong>student_id</strong> - Unique ID for each student</li>
                        <li><strong>first_name</strong> - Student's first name</li>
                        <li><strong>last_name</strong> - Student's last name</li>
                    </ul>
                    
                    <h6 class="alert-heading mt-2">Optional Columns:</h6>
                    <ul class="mb-0">
                        <li><strong>class</strong> - Student's class or grade</li>
                        <li><strong>email</strong> - Student's email address</li>
                    </ul>
                </div>
                
                <form id="importForm" action="import_students.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="excel_file" class="form-label required">Excel File</label>
                        <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx, .xls" required>
                        <div class="invalid-feedback">Please select an Excel file.</div>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="preview_first" name="preview_first" checked>
                        <label class="form-check-label" for="preview_first">
                            Preview data before import
                        </label>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-import"></i> Import Students
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Download Template</h5>
            </div>
            <div class="card-body">
                <p>Download a template Excel file with the correct column headers:</p>
                <div class="d-grid">
                    <a href="download_template.php?type=students" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Download Student Import Template
                    </a>
                </div>
                
                <hr>
                
                <h5>Import Instructions</h5>
                <ol>
                    <li>Download the template Excel file.</li>
                    <li>Fill in the student data in the template.</li>
                    <li>Save the file in Excel format (.xlsx or .xls).</li>
                    <li>Upload the file using the form on the left.</li>
                    <li>Review the data in the preview (if option checked).</li>
                    <li>Confirm the import to complete the process.</li>
                </ol>
                
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Note:</strong> If a student with the same student ID already exists, their information will be updated.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewModalLabel">Preview Import Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="previewData">
                    <!-- Preview data will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmImport" class="btn btn-primary" style="display: none;">
                    <i class="fas fa-check"></i> Confirm Import
                </button>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 