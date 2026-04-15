<?php
/**
 * Home page / Landing page
 */

// Include database connection
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// If user is already logged in, redirect to dashboard
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

// Set page title
$page_title = 'Welcome';
$page_header = 'School Activity Report System';

// Handle logo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_logo']) && $is_admin) {
    $result = upload_school_logo();
    if ($result['success']) {
        set_flash_message('Logo uploaded successfully!', 'success');
    } else {
        set_flash_message($result['message'], 'danger');
    }
    header('Location: index.php');
    exit;
}

// Include header
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-body">
                <h2>Welcome to School Activity Report System</h2>
                <p class="lead">A comprehensive solution for managing and reporting school activities.</p>
                <hr>
                <p>Our system provides teachers with tools to:</p>
                <ul>
                    <li>Record and manage student activities</li>
                    <li>Import student information from Excel files</li>
                    <li>Generate detailed reports</li>
                    <li>Analyze activity data</li>
                    <li>Export reports to PDF format</li>
                    <li>Collaborate with other teachers through group features</li>
                </ul>
                <p>Please log in to access the system.</p>
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">System Features</h5>
            </div>
            <div class="card-body">
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-file-import text-primary fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <h5>Import Excel Files</h5>
                        <p class="text-muted">Easily import student data from Excel spreadsheets.</p>
                    </div>
                </div>
                
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-chart-pie text-success fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <h5>Analyze Activities</h5>
                        <p class="text-muted">Get insights with visual analytics and reports.</p>
                    </div>
                </div>
                
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-file-pdf text-danger fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <h5>Export to PDF</h5>
                        <p class="text-muted">Create presentation-quality PDF reports.</p>
                    </div>
                </div>
                
                <div class="d-flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-users text-info fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <h5>Teacher Groups</h5>
                        <p class="text-muted">Collaborate with other teachers through groups.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($is_admin): ?>
<!-- Admin Section for Logo Upload -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0"><i class="fas fa-cog"></i> Administration Settings</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>School Logo</h5>
                        <p>Upload your school logo here. This will be displayed in the header and reports.</p>
                        
                        <?php
                        $logo_path = get_school_logo();
                        if ($logo_path) {
                            echo '<div class="mb-3">';
                            echo '<p>Current Logo:</p>';
                            echo '<img src="' . htmlspecialchars($logo_path) . '" alt="School Logo" class="img-fluid mb-3" style="max-height: 100px;">';
                            echo '</div>';
                        }
                        ?>
                        
                        <form action="index.php" method="post" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="logo" class="form-label">Select Logo File</label>
                                <input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg,image/gif">
                                <div class="form-text">Recommended size: 300px × 100px. Max file size: 2MB.</div>
                            </div>
                            <button type="submit" name="upload_logo" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Logo
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
// Include footer
include 'includes/footer.php';
?> 