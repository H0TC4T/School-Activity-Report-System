<?php
/**
 * Reports Management Page
 * 
 * This page allows users to view, search, filter, and manage reports.
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Check if user is logged in
require_login();

// Initialize variables
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success_message = '';
$current_teacher_id = get_current_user_id();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete report
    if (isset($_POST['delete_report'])) {
        $delete_id = isset($_POST['delete_id']) ? (int)$_POST['delete_id'] : 0;
        
        if ($delete_id > 0) {
            // Get report information
            $query = "SELECT * FROM reports WHERE id = $delete_id";
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                $report = $result->fetch_assoc();
                
                // Check if user has permission to delete this report
                if ($report['created_by'] != $current_teacher_id && !is_admin()) {
                    $errors[] = 'You do not have permission to delete this report';
                } else {
                    // Delete the report
                    $query = "DELETE FROM reports WHERE id = $delete_id";
                    if ($conn->query($query)) {
                        $success_message = 'Report deleted successfully';
                        $_SESSION['flash_message'] = $success_message;
                        $_SESSION['flash_type'] = 'success';
                        header('Location: reports.php');
                        exit;
                    } else {
                        $errors[] = 'Error deleting report: ' . $conn->error;
                    }
                }
            } else {
                $errors[] = 'Report not found';
            }
        }
    }
}

// Fetch specific report if viewing details
$report = null;
if ($action === 'view' && $report_id > 0) {
    $report = get_report($report_id);
    
    // Check if report exists and if user has permission to view it
    if (!$report) {
        $_SESSION['flash_message'] = 'Report not found';
        $_SESSION['flash_type'] = 'danger';
        header('Location: reports.php');
        exit;
    }
    
    // Check if user has permission to view private reports
    if ($report['is_public'] == 0 && $report['created_by'] != $current_teacher_id && !is_admin()) {
        $_SESSION['flash_message'] = 'You do not have permission to view this report';
        $_SESSION['flash_type'] = 'danger';
        header('Location: reports.php');
        exit;
    }
}

// Get reports for listing
$filter_public = isset($_GET['public']) ? $_GET['public'] : 'all';
$filter_creator = isset($_GET['creator']) ? (int)$_GET['creator'] : 0;
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$where_clauses = array();
$params = array();

// Handle filters
if ($filter_public === 'public') {
    $where_clauses[] = "r.is_public = 1";
} elseif ($filter_public === 'private') {
    // For private reports, user should only see their own unless they're an admin
    if (is_admin()) {
        $where_clauses[] = "r.is_public = 0";
    } else {
        $where_clauses[] = "r.is_public = 0 AND r.created_by = $current_teacher_id";
    }
} else {
    // Show all reports that are public or created by the user, unless admin
    if (!is_admin()) {
        $where_clauses[] = "(r.is_public = 1 OR r.created_by = $current_teacher_id)";
    }
}

if ($filter_creator > 0) {
    $where_clauses[] = "r.created_by = $filter_creator";
}

if (!empty($search)) {
    $search_term = clean_input($search);
    $where_clauses[] = "(r.title LIKE '%$search_term%' OR r.description LIKE '%$search_term%')";
}

// Build WHERE clause
$where = "";
if (!empty($where_clauses)) {
    $where = "WHERE " . implode(" AND ", $where_clauses);
}

// Get reports
$query = "SELECT r.*, CONCAT(t.first_name, ' ', t.last_name) as creator_name 
          FROM reports r
          JOIN teachers t ON r.created_by = t.id
          $where
          ORDER BY r.created_at DESC";

$result = $conn->query($query);

$reports = array();
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}

// Get all teachers for filter dropdown (admin only)
$teachers = array();
if (is_admin()) {
    $query = "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM teachers ORDER BY last_name, first_name";
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $teachers[$row['id']] = $row['name'];
        }
    }
}

// Set page title based on action
$page_title = ($action === 'view') ? 'View Report' : 'Reports';

// Include header
include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?>">
            <?php 
                echo $_SESSION['flash_message']; 
                unset($_SESSION['flash_message']);
                unset($_SESSION['flash_type']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if ($action === 'view' && $report): ?>
        <!-- Report View -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-file-alt"></i>
                    <?php echo htmlspecialchars($report['title']); ?>
                </div>
                <div>
                    <a href="reports.php" class="btn btn-sm btn-primary">Back to Reports</a>
                    
                    <!-- Export Buttons -->
                    <a href="export_pdf.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-danger">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
                    <a href="export_excel.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    
                    <?php if ($report['created_by'] == $current_teacher_id || is_admin()): ?>
                        <a href="create_report.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteReportModal<?php echo $report['id']; ?>">
                            Delete
                        </button>
                        
                        <!-- Toggle Public/Private -->
                        <button type="button" class="btn btn-sm btn-outline-secondary toggle-visibility" data-report-id="<?php echo $report['id']; ?>" data-is-public="<?php echo $report['is_public']; ?>">
                            <?php echo $report['is_public'] ? '<i class="fas fa-lock-open"></i> Set Private' : '<i class="fas fa-lock"></i> Set Public'; ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Created By:</strong> <?php echo htmlspecialchars($report['creator_name']); ?></p>
                    </div>
                    <div class="col-md-6 text-end">
                        <p><strong>Created:</strong> <?php echo date('F j, Y g:i A', strtotime($report['created_at'])); ?></p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <h5>Description:</h5>
                    <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                </div>
                
                <div class="report-content">
                    <?php 
                    // Parse and display report data
                    $report_data = json_decode($report['report_data'], true);
                    if (is_array($report_data)) {
                        // --- Custom Display for New Report Format ---
                        echo '<div class="mb-3">';
                        if (!empty($report_data['title_cn'])) {
                            echo '<div><b>Chinese Title:</b> ' . htmlspecialchars($report_data['title_cn']) . '</div>';
                        }
                        if (!empty($report_data['location'])) {
                            echo '<div><b>Location:</b> ' . htmlspecialchars($report_data['location']) . '</div>';
                        }
                        if (!empty($report_data['date'])) {
                            echo '<div><b>Date:</b> ' . htmlspecialchars($report_data['date']) . '</div>';
                        }
                        if (!empty($report_data['organizer'])) {
                            echo '<div><b>Organizer:</b> ' . htmlspecialchars(implode(", ", $report_data['organizer'])) . '</div>';
                        }
                        if (!empty($report_data['peringkat'])) {
                            echo '<div><b>Peringkat:</b> ' . htmlspecialchars($report_data['peringkat']) . '</div>';
                        }
                        if (!empty($report_data['pencapaian'])) {
                            echo '<div><b>Pencapaian:</b> ' . htmlspecialchars($report_data['pencapaian']) . '</div>';
                        }
                        if (!empty($report_data['teachers'])) {
                            echo '<div><b>Teachers:</b> ' . htmlspecialchars(implode(", ", $report_data['teachers'])) . '</div>';
                        }
                        echo '</div>';
                        // Peserta summary
                        if (!empty($report_data['peserta_summary'])) {
                            $ps = $report_data['peserta_summary'];
                            echo '<div class="mb-3"><b>Peserta Summary:</b> ';
                            echo 'Melayu (L: ' . (int)$ps['melayu_l'] . ', P: ' . (int)$ps['melayu_p'] . '), ';
                            echo 'Cina (L: ' . (int)$ps['cina_l'] . ', P: ' . (int)$ps['cina_p'] . '), ';
                            echo 'India (L: ' . (int)$ps['india_l'] . ', P: ' . (int)$ps['india_p'] . '), ';
                            echo 'Lain-lain (L: ' . (int)$ps['lain_l'] . ', P: ' . (int)$ps['lain_p'] . ')';
                            echo '</div>';
                        }
                        // Participants Table
                        if (!empty($report_data['participants'])) {
                            echo '<div class="mb-3"><b>Participants:</b>';
                            echo '<div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr>';
                            echo '<th>Name</th><th>Chinese Name</th><th>Class</th><th>No. Sek</th><th>Gender</th><th>Race</th><th>Religion</th><th>Achievement</th></tr></thead><tbody>';
                            foreach ($report_data['participants'] as $p) {
                                echo '<tr>';
                                echo '<td>' . htmlspecialchars($p['name']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['name_cn']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['class']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['no']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['gender']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['race']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['religion']) . '</td>';
                                echo '<td>' . htmlspecialchars($p['achievement']) . '</td>';
                                echo '</tr>';
                            }
                            echo '</tbody></table></div></div>';
                        }
                        // Objektif
                        if (!empty($report_data['objektif'])) {
                            echo '<div class="mb-3"><b>Objektif:</b><ul>';
                            foreach ($report_data['objektif'] as $o) {
                                echo '<li>' . htmlspecialchars($o) . '</li>';
                            }
                            echo '</ul></div>';
                        }
                        // Kandungan
                        if (!empty($report_data['kandungan'])) {
                            echo '<div class="mb-3"><b>Kandungan:</b><ul>';
                            foreach ($report_data['kandungan'] as $k) {
                                echo '<li>' . htmlspecialchars($k) . '</li>';
                            }
                            echo '</ul></div>';
                        }
                        // Penambahbaikan
                        if (!empty($report_data['penambahbaikan'])) {
                            echo '<div class="mb-3"><b>Penambahbaikan / Tindakan Susulan:</b><ul>';
                            foreach ($report_data['penambahbaikan'] as $pb) {
                                echo '<li>' . htmlspecialchars($pb) . '</li>';
                            }
                            echo '</ul></div>';
                        }
                        // Evidens
                        if (!empty($report_data['evidens'])) {
                            echo '<div class="mb-3"><b>Evidens:</b><ul>';
                            foreach ($report_data['evidens'] as $file) {
                                $filename = basename($file);
                                $is_img = preg_match('/\.(jpg|jpeg|png|gif)$/i', $filename);
                                if ($is_img) {
                                    echo '<li><a href="' . htmlspecialchars($file) . '" target="_blank"><img src="' . htmlspecialchars($file) . '" alt="' . htmlspecialchars($filename) . '" style="max-width:100px;max-height:100px;vertical-align:middle;" /></a></li>';
                                } else {
                                    echo '<li><a href="' . htmlspecialchars($file) . '" target="_blank">' . htmlspecialchars($filename) . '</a></li>';
                                }
                            }
                            echo '</ul></div>';
                        }
                        // Gambar
                        if (!empty($report_data['gambar'])) {
                            echo '<div class="mb-3"><b>Gambar:</b><div style="display:flex;flex-wrap:wrap;gap:10px;">';
                            foreach ($report_data['gambar'] as $file) {
                                $filename = basename($file);
                                $is_img = preg_match('/\.(jpg|jpeg|png|gif)$/i', $filename);
                                if ($is_img) {
                                    echo '<a href="' . htmlspecialchars($file) . '" target="_blank"><img src="' . htmlspecialchars($file) . '" alt="' . htmlspecialchars($filename) . '" style="max-width:120px;max-height:120px;margin-bottom:5px;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,0.08);" /></a>';
                                } else {
                                    echo '<a href="' . htmlspecialchars($file) . '" target="_blank">' . htmlspecialchars($filename) . '</a>';
                                }
                            }
                            echo '</div></div>';
                        }
                    } else {
                        echo '<p>No report data available or data format is not recognized.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <?php if ($report['created_by'] == $current_teacher_id || is_admin()): ?>
            <!-- Delete Report Modal -->
            <div class="modal fade" id="deleteReportModal<?php echo $report['id']; ?>" tabindex="-1" aria-labelledby="deleteReportModalLabel<?php echo $report['id']; ?>" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteReportModalLabel<?php echo $report['id']; ?>">Delete Report</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            Are you sure you want to delete this report? This action cannot be undone.
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <form method="POST" action="reports.php">
                                <input type="hidden" name="delete_id" value="<?php echo $report['id']; ?>">
                                <button type="submit" name="delete_report" class="btn btn-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <!-- Reports List -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-table"></i>
                    Reports List
                </div>
                <div>
                    <a href="create_report.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Create New Report
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <form method="GET" action="reports.php" class="row g-3">
                            <!-- Search -->
                            <div class="col-md-4">
                                <div class="input-group">
                                    <input type="text" class="form-control" placeholder="Search reports..." name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-outline-secondary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Public/Private Filter -->
                            <div class="col-md-3">
                                <select class="form-select" name="public" onchange="this.form.submit()">
                                    <option value="all" <?php echo $filter_public === 'all' ? 'selected' : ''; ?>>All Reports</option>
                                    <option value="public" <?php echo $filter_public === 'public' ? 'selected' : ''; ?>>Public Only</option>
                                    <option value="private" <?php echo $filter_public === 'private' ? 'selected' : ''; ?>>Private Only</option>
                                </select>
                            </div>
                            
                            <!-- Creator Filter (admin only) -->
                            <?php if (is_admin() && !empty($teachers)): ?>
                            <div class="col-md-3">
                                <select class="form-select" name="creator" onchange="this.form.submit()">
                                    <option value="0">All Teachers</option>
                                    <?php foreach ($teachers as $id => $name): ?>
                                        <option value="<?php echo $id; ?>" <?php echo $filter_creator === $id ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Clear Filters -->
                            <div class="col-md-2">
                                <a href="reports.php" class="btn btn-outline-secondary w-100">Clear Filters</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Reports Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Created By</th>
                                <th>Date Created</th>
                                <th>Visibility</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($reports)): ?>
                                <?php foreach ($reports as $report): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($report['title']); ?></td>
                                        <td><?php echo mb_substr(htmlspecialchars($report['description']), 0, 50) . (strlen($report['description']) > 50 ? '...' : ''); ?></td>
                                        <td><?php echo htmlspecialchars($report['creator_name']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($report['created_at'])); ?></td>
                                        <td>
                                            <span class="badge <?php echo $report['is_public'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo $report['is_public'] ? 'Public' : 'Private'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="reports.php?action=view&id=<?php echo $report['id']; ?>" class="btn btn-info" data-bs-toggle="tooltip" title="View Report">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <!-- Export buttons -->
                                                <a href="export_pdf.php?id=<?php echo $report['id']; ?>" class="btn btn-danger" data-bs-toggle="tooltip" title="Export as PDF">
                                                    <i class="fas fa-file-pdf"></i>
                                                </a>
                                                <a href="export_excel.php?id=<?php echo $report['id']; ?>" class="btn btn-success" data-bs-toggle="tooltip" title="Export as Excel">
                                                    <i class="fas fa-file-excel"></i>
                                                </a>
                                                
                                                <?php if ($report['created_by'] == $current_teacher_id || is_admin()): ?>
                                                    <a href="create_report.php?id=<?php echo $report['id']; ?>" class="btn btn-warning" data-bs-toggle="tooltip" title="Edit Report">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteReportModal<?php echo $report['id']; ?>" title="Delete Report">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    
                                                    <!-- Toggle Public/Private -->
                                                    <button type="button" class="btn btn-outline-secondary toggle-visibility" data-report-id="<?php echo $report['id']; ?>" data-is-public="<?php echo $report['is_public']; ?>" data-bs-toggle="tooltip" title="<?php echo $report['is_public'] ? 'Set Private' : 'Set Public'; ?>">
                                                        <i class="fas <?php echo $report['is_public'] ? 'fa-lock' : 'fa-lock-open'; ?>"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Delete Report Modal -->
                                            <div class="modal fade" id="deleteReportModal<?php echo $report['id']; ?>" tabindex="-1" aria-labelledby="deleteReportModalLabel<?php echo $report['id']; ?>" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="deleteReportModalLabel<?php echo $report['id']; ?>">Delete Report</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Are you sure you want to delete this report? This action cannot be undone.
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form method="POST" action="reports.php">
                                                                <input type="hidden" name="delete_id" value="<?php echo $report['id']; ?>">
                                                                <button type="submit" name="delete_report" class="btn btn-danger">Delete</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No reports found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- JavaScript for Chart Rendering (if viewing a report with chart) -->
<?php if ($action === 'view' && isset($chart_data)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reportData = <?php echo $chart_data; ?>;
    const ctx = document.getElementById('reportChart').getContext('2d');
    
    new Chart(ctx, {
        type: reportData.chart_type,
        data: {
            labels: reportData.data.labels,
            datasets: [{
                label: reportData.title || 'Report Data',
                data: reportData.data.values,
                backgroundColor: [
                    '#4e73df',
                    '#1cc88a',
                    '#36b9cc',
                    '#f6c23e',
                    '#e74a3b',
                    '#6f42c1',
                    '#fd7e14',
                    '#20c9a6',
                    '#5a5c69'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>
<?php endif; ?>

<!-- JavaScript for Toggle Visibility -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Setup visibility toggle buttons
    document.querySelectorAll('.toggle-visibility').forEach(button => {
        button.addEventListener('click', function() {
            const reportId = this.getAttribute('data-report-id');
            const isCurrentlyPublic = this.getAttribute('data-is-public') === '1';
            
            // Send AJAX request to toggle visibility
            const formData = new FormData();
            formData.append('report_id', reportId);
            formData.append('is_public', isCurrentlyPublic ? 0 : 1);
            
            fetch('ajax/toggle_report_visibility.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update the button state
                    this.setAttribute('data-is-public', data.is_public ? '1' : '0');
                    
                    if (data.is_public) {
                        this.innerHTML = '<i class="fas fa-lock"></i> Set Private';
                        if (this.classList.contains('btn-outline-secondary')) {
                            this.setAttribute('title', 'Set Private');
                            this.querySelector('i').classList.remove('fa-lock-open');
                            this.querySelector('i').classList.add('fa-lock');
                        }
                        // Also update badge if we're in the list view
                        const row = this.closest('tr');
                        if (row) {
                            const badge = row.querySelector('.badge');
                            if (badge) {
                                badge.textContent = 'Public';
                                badge.classList.remove('bg-secondary');
                                badge.classList.add('bg-success');
                            }
                        }
                    } else {
                        this.innerHTML = '<i class="fas fa-lock-open"></i> Set Public';
                        if (this.classList.contains('btn-outline-secondary')) {
                            this.setAttribute('title', 'Set Public');
                            this.querySelector('i').classList.remove('fa-lock');
                            this.querySelector('i').classList.add('fa-lock-open');
                        }
                        // Also update badge if we're in the list view
                        const row = this.closest('tr');
                        if (row) {
                            const badge = row.querySelector('.badge');
                            if (badge) {
                                badge.textContent = 'Private';
                                badge.classList.remove('bg-success');
                                badge.classList.add('bg-secondary');
                            }
                        }
                    }
                    
                    // Show success message
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success alert-dismissible fade show';
                    alertDiv.innerHTML = `
                        Report visibility updated to ${data.is_public ? 'public' : 'private'}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    `;
                    
                    const container = document.querySelector('.container-fluid');
                    container.insertBefore(alertDiv, container.firstChild);
                    
                    // Auto dismiss after 3 seconds
                    setTimeout(() => {
                        alertDiv.classList.remove('show');
                        setTimeout(() => alertDiv.remove(), 150);
                    }, 3000);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the report visibility.');
            });
        });
    });
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>