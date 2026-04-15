<?php
/**
 * View Student Activities Page
 * 
 * This page displays all activities a specific student is part of.
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Check if user is logged in
require_login();

// Check if student ID is provided
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($student_id <= 0) {
    $_SESSION['flash_message'] = 'Invalid student ID';
    $_SESSION['flash_type'] = 'danger';
    header('Location: students.php');
    exit;
}

// Get student information
$query = "SELECT * FROM students WHERE id = $student_id";
$result = $conn->query($query);

if (!$result || $result->num_rows === 0) {
    $_SESSION['flash_message'] = 'Student not found';
    $_SESSION['flash_type'] = 'danger';
    header('Location: students.php');
    exit;
}

$student = $result->fetch_assoc();

// Get student's activities
$query = "SELECT a.*, ap.participation_date, ap.remarks, CONCAT(t.first_name, ' ', t.last_name) as teacher_name
          FROM activity_participants ap
          JOIN activities a ON ap.activity_id = a.id
          LEFT JOIN teachers t ON a.teacher_id = t.id
          WHERE ap.student_id = $student_id
          ORDER BY a.start_date DESC";
$result = $conn->query($query);

$activities = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
}

// Get activity statistics
$stats = [
    'total' => count($activities),
    'types' => []
];

// Count activities by type
$activity_types = get_activity_types();
foreach ($activities as $activity) {
    $type = $activity['activity_type'];
    if (!isset($stats['types'][$type])) {
        $stats['types'][$type] = 1;
    } else {
        $stats['types'][$type]++;
    }
}

// Set page title
$page_title = 'Activities for ' . $student['first_name'] . ' ' . $student['last_name'];

// Include header
include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mt-4"><?php echo $page_title; ?></h1>
        <a href="students.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Back to Students
        </a>
    </div>
    
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?>">
            <?php 
                echo $_SESSION['flash_message']; 
                unset($_SESSION['flash_message']);
                unset($_SESSION['flash_type']);
            ?>
        </div>
    <?php endif; ?>
    
    <!-- Student Information Card -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-graduate"></i>
                    Student Information
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4 fw-bold">Student ID:</div>
                        <div class="col-md-8"><?php echo htmlspecialchars($student['student_id']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 fw-bold">Name:</div>
                        <div class="col-md-8"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                    </div>
                    <?php if (!empty($student['class'])): ?>
                    <div class="row mb-2">
                        <div class="col-md-4 fw-bold">Class:</div>
                        <div class="col-md-8"><?php echo htmlspecialchars($student['class']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($student['email'])): ?>
                    <div class="row mb-2">
                        <div class="col-md-4 fw-bold">Email:</div>
                        <div class="col-md-8"><?php echo htmlspecialchars($student['email']); ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="mt-3">
                        <a href="students.php?action=edit&id=<?php echo $student_id; ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-edit"></i> Edit Student
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-pie"></i>
                    Activity Statistics
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <div class="text-center">
                                <div class="display-4"><?php echo $stats['total']; ?></div>
                                <div class="text-muted">Total Activities</div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <?php if (!empty($stats['types'])): ?>
                                <div class="mb-2 fw-bold">Activities by Type:</div>
                                <?php foreach ($stats['types'] as $type => $count): ?>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><?php echo isset($activity_types[$type]) ? $activity_types[$type] : $type; ?></span>
                                        <span class="badge bg-primary rounded-pill"><?php echo $count; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted">No activities found</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Activities List -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-calendar-alt"></i>
                Student Activities
            </div>
            <?php if ($stats['total'] > 0): ?>
            <a href="#" class="btn btn-sm btn-success" onclick="window.print()">
                <i class="fas fa-print"></i> Print Activities
            </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (!empty($activities)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Teacher</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                                <?php
                                // Determine activity status
                                $today = date('Y-m-d');
                                $status = '';
                                $badge_class = '';
                                
                                if ($activity['end_date'] && $activity['end_date'] < $today) {
                                    $status = 'Completed';
                                    $badge_class = 'bg-secondary';
                                } elseif ($activity['start_date'] > $today) {
                                    $status = 'Upcoming';
                                    $badge_class = 'bg-primary';
                                } else {
                                    $status = 'Active';
                                    $badge_class = 'bg-success';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($activity['title']); ?>
                                        <span class="badge <?php echo $badge_class; ?> ms-1"><?php echo $status; ?></span>
                                    </td>
                                    <td><?php echo isset($activity_types[$activity['activity_type']]) ? $activity_types[$activity['activity_type']] : $activity['activity_type']; ?></td>
                                    <td><?php echo format_date($activity['start_date']); ?> - <?php echo format_date($activity['end_date']); ?></td>
                                    <td><?php echo htmlspecialchars($activity['teacher_name']); ?></td>
                                    <td><?php echo !empty($activity['remarks']) ? htmlspecialchars($activity['remarks']) : '<em class="text-muted">No remarks</em>'; ?></td>
                                    <td>
                                        <a href="view_activity.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-info" data-bs-toggle="tooltip" title="View Activity Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> This student has not participated in any activities yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- JavaScript for Tooltips -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<!-- Print Styles -->
<style media="print">
    header, footer, .btn, nav {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .card-header {
        background-color: white !important;
        border-bottom: 1px solid #ddd !important;
    }
    
    body {
        padding: 0 !important;
        margin: 0 !important;
    }
    
    @page {
        margin: 1cm;
    }
    
    h1 {
        font-size: 16pt !important;
    }
    
    .container-fluid {
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
</style>

<?php
// Include footer
include 'includes/footer.php';
?> 