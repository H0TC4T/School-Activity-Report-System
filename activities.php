<?php
/**
 * Activities Management Page
 * 
 * This page allows users to view, create, edit, and manage activities.
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Check if user is logged in
require_login();

// Initialize variables
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$activity_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success_message = '';
$current_teacher_id = get_current_user_id();
$activity_types = get_activity_types();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create or update activity
    if (isset($_POST['save_activity'])) {
        $title = isset($_POST['title']) ? $_POST['title'] : '';
        $description = isset($_POST['description']) ? $_POST['description'] : '';
        $activity_type = isset($_POST['activity_type']) ? $_POST['activity_type'] : '';
        $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
        $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';
        $is_public = isset($_POST['is_public']) ? 1 : 0;
        
        // Validation
        if (empty($title)) {
            $errors[] = 'Activity title is required';
        }
        if (empty($activity_type)) {
            $errors[] = 'Activity type is required';
        }
        if (empty($start_date)) {
            $errors[] = 'Start date is required';
        }
        if (empty($end_date)) {
            $errors[] = 'End date is required';
        }
        if (!empty($start_date) && !empty($end_date) && strtotime($end_date) < strtotime($start_date)) {
            $errors[] = 'End date cannot be before start date';
        }
        
        if (empty($errors)) {
            // If editing existing activity
            if ($activity_id > 0) {
                // Check if user has permission to edit this activity
                if (!teacher_has_activity_access($activity_id)) {
                    $errors[] = 'You do not have permission to edit this activity';
                } else {
                    // Update activity
                    $query = "UPDATE activities SET 
                              title = '" . clean_input($title) . "',
                              description = '" . clean_input($description) . "',
                              activity_type = '" . clean_input($activity_type) . "',
                              start_date = '" . clean_input($start_date) . "',
                              end_date = '" . clean_input($end_date) . "',
                              is_public = $is_public
                              WHERE id = $activity_id";
                              
                    if ($conn->query($query)) {
                        $success_message = 'Activity updated successfully';
                        $_SESSION['flash_message'] = $success_message;
                        $_SESSION['flash_type'] = 'success';
                        header('Location: activities.php');
                        exit;
                    } else {
                        $errors[] = 'Error updating activity: ' . $conn->error;
                    }
                }
            } else {
                // Create new activity
                $result = add_activity($title, $description, $activity_type, $start_date, $end_date, $current_teacher_id, $is_public);
                
                if ($result) {
                    $success_message = 'Activity created successfully';
                    $_SESSION['flash_message'] = $success_message;
                    $_SESSION['flash_type'] = 'success';
                    header('Location: activities.php');
                    exit;
                } else {
                    $errors[] = 'Error creating activity: ' . $conn->error;
                }
            }
        }
    }
    
    // Delete activity
    if (isset($_POST['delete_activity'])) {
        $delete_id = isset($_POST['delete_id']) ? (int)$_POST['delete_id'] : 0;
        
        if ($delete_id > 0) {
            // Check if user has permission to delete this activity
            if (!teacher_has_activity_access($delete_id)) {
                $errors[] = 'You do not have permission to delete this activity';
            } else {
                // First delete all participants
                $query = "DELETE FROM activity_participants WHERE activity_id = $delete_id";
                $conn->query($query);
                
                // Then delete the activity
                $query = "DELETE FROM activities WHERE id = $delete_id";
                if ($conn->query($query)) {
                    $success_message = 'Activity deleted successfully';
                    $_SESSION['flash_message'] = $success_message;
                    $_SESSION['flash_type'] = 'success';
                    header('Location: activities.php');
                    exit;
                } else {
                    $errors[] = 'Error deleting activity: ' . $conn->error;
                }
            }
        }
    }
}

// Get activity data if editing
$activity = null;
if ($action === 'edit' && $activity_id > 0) {
    $activity = get_activity($activity_id);
    
    // Check if activity exists and user has permission to edit
    if (!$activity || !teacher_has_activity_access($activity_id)) {
        $_SESSION['flash_message'] = 'You do not have permission to edit this activity';
        $_SESSION['flash_type'] = 'danger';
        header('Location: activities.php');
        exit;
    }
}

// Get activities for listing
$filter_month = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_teacher = isset($_GET['teacher']) ? (int)$_GET['teacher'] : 0;
$order_by = isset($_GET['order_by']) ? $_GET['order_by'] : 'date_desc';

$filters = array();
if ($filter_month > 0) {
    $filters['month'] = $filter_month;
}
if (!empty($filter_type)) {
    $filters['type'] = $filter_type;
}
if ($filter_teacher > 0) {
    $filters['teacher_id'] = $filter_teacher;
} elseif (!is_admin()) {
    // If not admin, only show own activities and public activities
    $filters['teacher_id'] = $current_teacher_id;
    $filters['is_public'] = 1;
}
$filters['order_by'] = $order_by;

$activities = get_activities($filters);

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

// Set page title
$page_title = ($action === 'create' || $action === 'edit') ? 'Manage Activity' : 'Activities';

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
    
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <!-- Activity Form -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-edit"></i>
                <?php echo ($action === 'create') ? 'Create New Activity' : 'Edit Activity'; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?php echo ($action === 'edit') ? "activities.php?action=edit&id=$activity_id" : 'activities.php?action=create'; ?>" class="needs-validation" novalidate>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="title" class="form-label required">Activity Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo isset($activity) ? htmlspecialchars($activity['title']) : ''; ?>" required>
                            <div class="invalid-feedback">Please enter an activity title.</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="activity_type" class="form-label required">Activity Type</label>
                            <select class="form-select" id="activity_type" name="activity_type" required>
                                <option value="">Select Activity Type</option>
                                <?php foreach ($activity_types as $type_key => $type_name): ?>
                                    <option value="<?php echo $type_key; ?>" <?php echo (isset($activity) && $activity['activity_type'] === $type_key) ? 'selected' : ''; ?>>
                                        <?php echo $type_name; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select an activity type.</div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label required">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo isset($activity) ? $activity['start_date'] : ''; ?>" required>
                            <div class="invalid-feedback">Please select a start date.</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="end_date" class="form-label required">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo isset($activity) ? $activity['end_date'] : ''; ?>" required>
                            <div class="invalid-feedback">Please select an end date.</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo isset($activity) ? htmlspecialchars($activity['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_public" name="is_public" <?php echo (!isset($activity) || $activity['is_public'] == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_public">Make this activity visible to other teachers</label>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" name="save_activity" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Activity
                        </button>
                        <a href="activities.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- Activities List -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-calendar-alt me-1"></i>
                    Activities List
                </div>
                <div>
                    <a href="activities.php?action=create" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Create New Activity
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <form method="GET" action="activities.php" class="row g-3">
                            <div class="col-md-2">
                                <label for="month" class="form-label">Month</label>
                                <select class="form-select" id="month" name="month">
                                    <option value="0">All Months</option>
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($filter_month === $i) ? 'selected' : ''; ?>>
                                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-2">
                                <label for="type" class="form-label">Activity Type</label>
                                <select class="form-select" id="type" name="type">
                                    <option value="">All Types</option>
                                    <?php foreach ($activity_types as $type_key => $type_name): ?>
                                        <option value="<?php echo $type_key; ?>" <?php echo ($filter_type === $type_key) ? 'selected' : ''; ?>>
                                            <?php echo $type_name; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <?php if (is_admin() && !empty($teachers)): ?>
                                <div class="col-md-3">
                                    <label for="teacher" class="form-label">Teacher</label>
                                    <select class="form-select" id="teacher" name="teacher">
                                        <option value="0">All Teachers</option>
                                        <?php foreach ($teachers as $teacher_id => $teacher_name): ?>
                                            <option value="<?php echo $teacher_id; ?>" <?php echo ($filter_teacher === $teacher_id) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($teacher_name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <div class="col-md-2">
                                <label for="order_by" class="form-label">Sort By</label>
                                <select class="form-select" id="order_by" name="order_by">
                                    <option value="date_desc" <?php echo ($order_by === 'date_desc') ? 'selected' : ''; ?>>Date (Newest First)</option>
                                    <option value="date_asc" <?php echo ($order_by === 'date_asc') ? 'selected' : ''; ?>>Date (Oldest First)</option>
                                    <option value="title" <?php echo ($order_by === 'title') ? 'selected' : ''; ?>>Title</option>
                                    <option value="type" <?php echo ($order_by === 'type') ? 'selected' : ''; ?>>Activity Type</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter"></i> Apply Filters
                                </button>
                                <a href="activities.php" class="btn btn-secondary">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Activities Table -->
                <?php if (empty($activities)): ?>
                    <div class="alert alert-info">
                        No activities found. Create a new activity to get started.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Teacher</th>
                                    <th>Visibility</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($activity['title']); ?></td>
                                        <td>
                                            <?php 
                                            $type_key = $activity['activity_type'];
                                            echo isset($activity_types[$type_key]) ? $activity_types[$type_key] : $type_key; 
                                            ?>
                                        </td>
                                        <td><?php echo format_date($activity['start_date']); ?></td>
                                        <td><?php echo format_date($activity['end_date']); ?></td>
                                        <td><?php echo htmlspecialchars($activity['teacher_name']); ?></td>
                                        <td>
                                            <?php if ($activity['is_public'] == 1): ?>
                                                <span class="badge bg-success">Public</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Private</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="activity_details.php?id=<?php echo $activity['id']; ?>" class="btn btn-info" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if (teacher_has_activity_access($activity['id'])): ?>
                                                    <a href="activities.php?action=edit&id=<?php echo $activity['id']; ?>" class="btn btn-primary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $activity['id']; ?>" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    
                                                    <!-- Delete Confirmation Modal -->
                                                    <div class="modal fade" id="deleteModal<?php echo $activity['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $activity['id']; ?>" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title" id="deleteModalLabel<?php echo $activity['id']; ?>">Confirm Delete</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    Are you sure you want to delete the activity "<?php echo htmlspecialchars($activity['title']); ?>"? 
                                                                    This will also delete all student participation records for this activity.
                                                                    This action cannot be undone.
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <form method="POST" action="activities.php">
                                                                        <input type="hidden" name="delete_id" value="<?php echo $activity['id']; ?>">
                                                                        <button type="submit" name="delete_activity" class="btn btn-danger">Delete Activity</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer
include 'includes/footer.php';
?> 