<?php
/**
 * Filter Activities via AJAX
 */

// Include necessary files
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Check if user is logged in
if (!is_logged_in()) {
    echo '<div class="alert alert-danger">Authentication required</div>';
    exit;
}

// Get filter parameters
$filters = [];

// Month filter
if (isset($_POST['month']) && !empty($_POST['month'])) {
    $filters['month'] = (int)$_POST['month'];
}

// Activity type filter
if (isset($_POST['activity_type']) && !empty($_POST['activity_type'])) {
    $filters['type'] = clean_input($_POST['activity_type']);
}

// Teacher filter
if (isset($_POST['teacher_id']) && !empty($_POST['teacher_id'])) {
    $filters['teacher_id'] = (int)$_POST['teacher_id'];
}

// Visibility filter (public/private)
if (isset($_POST['visibility']) && $_POST['visibility'] !== '') {
    $filters['is_public'] = (int)$_POST['visibility'];
}

// Sort order
if (isset($_POST['sort_by']) && !empty($_POST['sort_by'])) {
    $filters['order_by'] = clean_input($_POST['sort_by']);
}

// Get filtered activities
$activities = get_activities($filters);

// Check if any activities were found
if (empty($activities)) {
    echo '<div class="alert alert-info">No activities found matching the selected filters.</div>';
    exit;
}

// Output the filtered activities table
?>
<table class="table table-hover datatable">
    <thead>
        <tr>
            <th>Title</th>
            <th>Type</th>
            <th>Date</th>
            <th>Teacher</th>
            <th>Visibility</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($activities as $activity): 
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
            
            // Visibility icon
            $visibility_icon = $activity['is_public'] ? 'fa-eye' : 'fa-eye-slash';
            $visibility_text = $activity['is_public'] ? 'Public' : 'Private';
        ?>
        <tr>
            <td><?php echo htmlspecialchars($activity['title']); ?></td>
            <td><?php echo htmlspecialchars($activity['activity_type']); ?></td>
            <td><?php echo format_date($activity['start_date']); ?></td>
            <td><?php echo htmlspecialchars($activity['teacher_name']); ?></td>
            <td><i class="fas <?php echo $visibility_icon; ?>" data-bs-toggle="tooltip" title="<?php echo $visibility_text; ?>"></i></td>
            <td><span class="badge <?php echo $badge_class; ?>"><?php echo $status; ?></span></td>
            <td class="table-actions">
                <a href="view_activity.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-info" data-bs-toggle="tooltip" title="View Details">
                    <i class="fas fa-eye"></i>
                </a>
                
                <?php if ($activity['teacher_id'] == get_current_user_id() || is_admin()): ?>
                <a href="edit_activity.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="Edit Activity">
                    <i class="fas fa-edit"></i>
                </a>
                <a href="delete_activity.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete Activity" data-confirm="Are you sure you want to delete this activity?">
                    <i class="fas fa-trash"></i>
                </a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
    // Reinitialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
</script> 