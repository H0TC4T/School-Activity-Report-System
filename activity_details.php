<?php
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$activity_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$activity = null;
$participants = [];
$status = '';
$num_participants = 0;
$teacher_email = '';
$created_at = '';
$updated_at = '';
$type_label = '';

if ($activity_id > 0) {
    // Get activity details
    $activity = get_activity($activity_id);
    if ($activity) {
        // Get teacher name and email
        $teacher_name = isset($activity['teacher_name']) ? $activity['teacher_name'] : '';
        if (!$teacher_name && isset($activity['teacher_id'])) {
            $teacher = get_teacher($activity['teacher_id']);
            $teacher_name = $teacher ? $teacher['first_name'] . ' ' . $teacher['last_name'] : '';
            $teacher_email = $teacher ? $teacher['email'] : '';
        } else {
            $teacher_email = isset($activity['teacher_email']) ? $activity['teacher_email'] : '';
        }
        // Get participants
        $participants = get_activity_participants($activity_id);
        $num_participants = count($participants);
        // Status
        $now = date('Y-m-d');
        if ($activity['start_date'] > $now) {
            $status = 'Upcoming';
        } elseif ($activity['end_date'] < $now) {
            $status = 'Completed';
        } else {
            $status = 'Ongoing';
        }
        // Type label
        $activity_types = get_activity_types();
        $type_key = $activity['activity_type'];
        $type_label = isset($activity_types[$type_key]) ? $activity_types[$type_key] : $type_key;
        // Created/updated
        $created_at = isset($activity['created_at']) ? $activity['created_at'] : '';
        $updated_at = isset($activity['updated_at']) ? $activity['updated_at'] : '';
    }
}

$page_title = $activity ? 'Activity Details' : 'Activity Not Found';
include 'includes/header.php';
?>
<div class="container py-4">
    <div class="card mb-4">
        <div class="card-header spb-navbar">
            <h4 class="mb-0">Activity Details</h4>
        </div>
        <div class="card-body">
            <?php if (!$activity): ?>
                <div class="alert alert-danger">Activity not found.</div>
            <?php else: ?>
                <dl class="row mb-0">
                    <dt class="col-sm-3">Title</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($activity['title']); ?></dd>

                    <dt class="col-sm-3">Type</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($type_label); ?></dd>

                    <dt class="col-sm-3">Status</dt>
                    <dd class="col-sm-9">
                        <?php if ($status === 'Upcoming'): ?>
                            <span class="badge badge-upcoming">Upcoming</span>
                        <?php elseif ($status === 'Ongoing'): ?>
                            <span class="badge badge-active">Ongoing</span>
                        <?php else: ?>
                            <span class="badge badge-completed">Completed</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-3">Description</dt>
                    <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></dd>

                    <dt class="col-sm-3">Start Date</dt>
                    <dd class="col-sm-9"><?php echo format_date($activity['start_date']); ?></dd>

                    <dt class="col-sm-3">End Date</dt>
                    <dd class="col-sm-9"><?php echo format_date($activity['end_date']); ?></dd>

                    <dt class="col-sm-3">Teacher</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($teacher_name); ?></dd>

                    <dt class="col-sm-3">Teacher Email</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($teacher_email); ?></dd>

                    <dt class="col-sm-3">Visibility</dt>
                    <dd class="col-sm-9">
                        <?php if ($activity['is_public'] == 1): ?>
                            <span class="badge badge-active">Public</span>
                        <?php else: ?>
                            <span class="badge badge-completed">Private</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-3">Participants</dt>
                    <dd class="col-sm-9"><?php echo $num_participants; ?></dd>

                    <?php if ($created_at): ?>
                        <dt class="col-sm-3">Created At</dt>
                        <dd class="col-sm-9"><?php echo format_date($created_at); ?></dd>
                    <?php endif; ?>
                    <?php if ($updated_at): ?>
                        <dt class="col-sm-3">Last Updated</dt>
                        <dd class="col-sm-9"><?php echo format_date($updated_at); ?></dd>
                    <?php endif; ?>
                </dl>
                <hr>
                <h5>Participants</h5>
                <?php if (empty($participants)): ?>
                    <div class="text-muted">No participants recorded.</div>
                <?php else: ?>
                    <ul class="list-group mb-3">
                        <?php foreach ($participants as $p): ?>
                            <li class="list-group-item student-list-item">
                                <?php echo htmlspecialchars($p['student_name']); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a href="activities.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Activities</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
// Helper: get_activity_participants
function get_activity_participants($activity_id) {
    global $conn;
    $participants = [];
    $query = "SELECT s.first_name, s.last_name, CONCAT(s.first_name, ' ', s.last_name) AS student_name
              FROM activity_participants ap
              JOIN students s ON ap.student_id = s.student_id
              WHERE ap.activity_id = " . (int)$activity_id;
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $participants[] = $row;
        }
    }
    return $participants;
}
// Helper: get_teacher (if not already defined)
if (!function_exists('get_teacher')) {
    function get_teacher($teacher_id) {
        global $conn;
        $query = "SELECT * FROM teachers WHERE id = " . (int)$teacher_id;
        $result = $conn->query($query);
        return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
    }
}
?> 