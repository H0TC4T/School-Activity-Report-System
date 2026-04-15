<?php
/**add_activity.php
 * Dashboard page
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Require user to be logged in
require_login();

// Get statistics for dashboard
$stats = get_statistics();

// Set page title and header
$page_title = 'Dashboard';
$page_header = 'Dashboard';

// Include header
include 'includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row">
    <!-- Total Students Card -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="stat-card primary">
                    <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                    <div class="stat-label">Total Students</div>
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Total Activities Card -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="stat-card success">
                    <div class="stat-value"><?php echo $stats['total_activities']; ?></div>
                    <div class="stat-label">Total Activities</div>
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Activities This Month Card -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $stats['activities_by_month'][date('n')]; ?></div>
                    <div class="stat-label">Activities This Month</div>
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Most Common Activity Type Card -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="stat-card warning">
                    <div class="stat-value">
                        <?php
                        if (!empty($stats['activities_by_type'])) {
                            $activity_types = get_activity_types();
                            $max_type = array_keys($stats['activities_by_type'], max($stats['activities_by_type']))[0];
                            echo $activity_types[$max_type] ?? $max_type;
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </div>
                    <div class="stat-label">Most Common Activity</div>
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <!-- Activity Types Chart -->
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Activity Types Distribution</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="activityTypesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Activities Chart -->
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Monthly Activities (<?php echo date('Y'); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Recent Activities</h5>
        <a href="activities.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Teacher</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Get recent activities
                    $activities = get_activities(array('order_by' => 'date_desc', 'limit' => 5));
                    
                    if (!empty($activities)):
                        foreach ($activities as $activity):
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
                        <td><?php echo htmlspecialchars($activity['title']); ?></td>
                        <td><?php echo htmlspecialchars($activity['activity_type']); ?></td>
                        <td><?php echo format_date($activity['start_date']); ?></td>
                        <td><?php echo htmlspecialchars($activity['teacher_name']); ?></td>
                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $status; ?></span></td>
                        <td>
                            <a href="view_activity.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-info" data-bs-toggle="tooltip" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="6" class="text-center">No activities found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">
                    <a href="activities.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Add New Activity
                    </a>
                    <a href="import_students.php" class="btn btn-success">
                        <i class="fas fa-file-import"></i> Import Students
                    </a>
                    <a href="create_report.php" class="btn btn-info">
                        <i class="fas fa-chart-bar"></i> Create Report
                    </a>
                    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                    <a href="#" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#logoUploadModal">
                        <i class="fas fa-school"></i> Change School Logo
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">System Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-group">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-calendar"></i> Current School Year</span>
                        <span class="badge bg-primary rounded-pill"><?php echo date('Y'); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-user"></i> Your Role</span>
                        <span class="badge bg-info rounded-pill"><?php echo $_SESSION['is_admin'] ? 'Administrator' : 'Teacher'; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock"></i> Last Login</span>
                        <span><?php echo date('M j, Y g:i A'); ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- AJAX endpoints for chart data -->
<script>
// Prepare chart data for JavaScript
const activityTypeLabels = <?php 
    $labels = array();
    $values = array();
    $activity_types = get_activity_types();
    
    foreach ($stats['activities_by_type'] as $type => $count) {
        $labels[] = $activity_types[$type] ?? $type;
        $values[] = $count;
    }
    
    echo json_encode($labels);
?>;

const activityTypeValues = <?php echo json_encode($values); ?>;

const monthlyLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const monthlyValues = <?php echo json_encode(array_values($stats['activities_by_month'])); ?>;

// Override the AJAX chart loading to use the data we already have
$(document).ready(function() {
    // Activity Types Chart
    if ($('#activityTypesChart').length) {
        const ctx = document.getElementById('activityTypesChart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: activityTypeLabels,
                datasets: [{
                    data: activityTypeValues,
                    backgroundColor: [
                        '#4e73df',
                        '#1cc88a',
                        '#36b9cc',
                        '#f6c23e',
                        '#e74a3b'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // Monthly Activities Chart
    if ($('#monthlyChart').length) {
        const ctx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: 'Activities',
                    data: monthlyValues,
                    backgroundColor: '#4e73df',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>

<!-- Logo Upload Modal -->
<?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
<div class="modal fade" id="logoUploadModal" tabindex="-1" aria-labelledby="logoUploadModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="logoUploadModalLabel"><i class="fas fa-school"></i> Change School Logo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php
                $logo_path = get_school_logo();
                if ($logo_path) {
                    echo '<div class="text-center mb-3">';
                    echo '<p>Current Logo:</p>';
                    echo '<img src="' . htmlspecialchars($logo_path) . '" alt="School Logo" class="img-fluid mb-3" style="max-height: 100px;">';
                    echo '</div>';
                }
                ?>
                
                <form action="process_logo_upload.php" method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="logo" class="form-label">Select New Logo</label>
                        <input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg,image/gif" required>
                        <div class="form-text">Recommended size: 300px × 100px. Max file size: 2MB.</div>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> The logo will be displayed in the navigation bar and can be used in reports.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Logo</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?> 