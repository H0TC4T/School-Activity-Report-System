<?php
/**
 * Teachers Management Page
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Require admin privileges
require_admin();

// Initialize variables
$errors = [];
$success = [];
$teachers = [];
$edit_teacher = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add/Edit teacher form
    if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
        $teacher_id = isset($_POST['teacher_id']) ? $_POST['teacher_id'] : '';
        $first_name = isset($_POST['first_name']) ? $_POST['first_name'] : '';
        $last_name = isset($_POST['last_name']) ? $_POST['last_name'] : '';
        $email = isset($_POST['email']) ? $_POST['email'] : '';
        $is_admin = isset($_POST['is_admin']) ? 1 : 0;
        
        // Basic validation
        if (empty($teacher_id)) {
            $errors[] = 'Teacher ID is required';
        }
        if (empty($first_name)) {
            $errors[] = 'First name is required';
        }
        if (empty($last_name)) {
            $errors[] = 'Last name is required';
        }
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        // If editing, get the teacher ID
        $edit_id = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
        
        // Check if email already exists (except for current teacher if editing)
        if (empty($errors)) {
            $email_check = clean_input($email);
            $query = "SELECT id FROM teachers WHERE email = '$email_check'";
            if ($edit_id > 0) {
                $query .= " AND id != $edit_id";
            }
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                $errors[] = 'Email address is already in use';
            }
        }
        
        // If no errors, add or update teacher
        if (empty($errors)) {
            $teacher_id = clean_input($teacher_id);
            $first_name = clean_input($first_name);
            $last_name = clean_input($last_name);
            $email = clean_input($email);
            
            if ($_POST['action'] === 'add') {
                // Generate a random password
                $password = substr(md5(uniqid(mt_rand(), true)), 0, 8);
                
                // Add new teacher
                $result = add_teacher($teacher_id, $first_name, $last_name, $email, $password, $is_admin);
                
                if ($result) {
                    $success[] = "Teacher added successfully. Temporary password: $password";
                } else {
                    $errors[] = 'Failed to add teacher: ' . $conn->error;
                }
            } else {
                // Update existing teacher
                $query = "UPDATE teachers SET 
                          teacher_id = '$teacher_id',
                          first_name = '$first_name',
                          last_name = '$last_name',
                          email = '$email',
                          is_admin = $is_admin
                          WHERE id = $edit_id";
                          
                if ($conn->query($query)) {
                    $success[] = 'Teacher updated successfully';
                } else {
                    $errors[] = 'Failed to update teacher: ' . $conn->error;
                }
            }
        }
    }
    
    // Reset password form
    elseif (isset($_POST['action']) && $_POST['action'] === 'reset_password') {
        $teacher_id = isset($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : 0;
        
        if ($teacher_id > 0) {
            // Generate a new random password
            $password = substr(md5(uniqid(mt_rand(), true)), 0, 8);
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "UPDATE teachers SET password = '$hashed_password' WHERE id = $teacher_id";
            
            if ($conn->query($query)) {
                $success[] = "Password reset successfully. New temporary password: $password";
            } else {
                $errors[] = 'Failed to reset password: ' . $conn->error;
            }
        } else {
            $errors[] = 'Invalid teacher ID';
        }
    }
    
    // Delete teacher form
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $teacher_id = isset($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : 0;
        
        if ($teacher_id > 0) {
            // Check if this is the current user
            if ($teacher_id === get_current_user_id()) {
                $errors[] = 'You cannot delete your own account';
            } else {
                // Check if teacher has activities
                $query = "SELECT COUNT(*) as count FROM activities WHERE teacher_id = $teacher_id";
                $result = $conn->query($query);
                $row = $result->fetch_assoc();
                
                if ($row['count'] > 0) {
                    $errors[] = 'This teacher has activities assigned. Please reassign or delete these activities first.';
                } else {
                    // Delete teacher
                    $query = "DELETE FROM teachers WHERE id = $teacher_id";
                    
                    if ($conn->query($query)) {
                        $success[] = 'Teacher deleted successfully';
                    } else {
                        $errors[] = 'Failed to delete teacher: ' . $conn->error;
                    }
                }
            }
        } else {
            $errors[] = 'Invalid teacher ID';
        }
    }
}

// Handle edit request
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    $edit_teacher = get_teacher($edit_id);
    
    if (!$edit_teacher) {
        $errors[] = 'Teacher not found';
    }
}

// Get all teachers
$query = "SELECT * FROM teachers ORDER BY last_name, first_name";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $teachers[] = $row;
    }
}

// Set page title and header
$page_title = 'Manage Teachers';
$page_header = 'Manage Teachers';

// Include header
include 'includes/header.php';
?>

<!-- Success and Error Messages -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success">
        <ul class="mb-0">
            <?php foreach ($success as $msg): ?>
                <li><?php echo $msg; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Teacher Form -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><?php echo $edit_teacher ? 'Edit Teacher' : 'Add New Teacher'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="teachers.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $edit_teacher ? 'edit' : 'add'; ?>">
                    <?php if ($edit_teacher): ?>
                        <input type="hidden" name="edit_id" value="<?php echo $edit_teacher['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="teacher_id" class="form-label">Teacher ID</label>
                        <input type="text" class="form-control" id="teacher_id" name="teacher_id" value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['teacher_id']) : ''; ?>" required>
                        <div class="invalid-feedback">Teacher ID is required</div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['first_name']) : ''; ?>" required>
                            <div class="invalid-feedback">First name is required</div>
                        </div>
                        
                        <div class="col">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['last_name']) : ''; ?>" required>
                            <div class="invalid-feedback">Last name is required</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['email']) : ''; ?>" required>
                        <div class="invalid-feedback">Valid email is required</div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_admin" name="is_admin" <?php echo ($edit_teacher && $edit_teacher['is_admin'] == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_admin">Administrator Access</label>
                    </div>
                    
                    <?php if (!$edit_teacher): ?>
                        <div class="alert alert-info">
                            <small>A temporary password will be generated for the new teacher.</small>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $edit_teacher ? 'Update Teacher' : 'Add Teacher'; ?>
                        </button>
                        
                        <?php if ($edit_teacher): ?>
                            <a href="teachers.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel Edit
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($edit_teacher): ?>
            <!-- Reset Password Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Reset Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="teachers.php" onsubmit="return confirm('Are you sure you want to reset this teacher\'s password?');">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="teacher_id" value="<?php echo $edit_teacher['id']; ?>">
                        
                        <div class="alert alert-warning">
                            <small>This will generate a new temporary password for the teacher.</small>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Reset Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Teachers List -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Teachers List</h5>
            </div>
            <div class="card-body">
                <?php if (empty($teachers)): ?>
                    <div class="alert alert-info">No teachers found.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="teachersTable">
                            <thead>
                                <tr>
                                    <th>Teacher ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teachers as $teacher): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($teacher['teacher_id']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                        <td>
                                            <?php if ($teacher['is_admin'] == 1): ?>
                                                <span class="badge bg-danger">Administrator</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Teacher</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="teachers.php?action=edit&id=<?php echo $teacher['id']; ?>" class="btn btn-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($teacher['id'] != get_current_user_id()): ?>
                                                    <button type="button" class="btn btn-danger" title="Delete" 
                                                            onclick="confirmDelete(<?php echo $teacher['id']; ?>, '<?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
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
    </div>
</div>

<!-- Delete Teacher Modal -->
<div class="modal fade" id="deleteTeacherModal" tabindex="-1" aria-labelledby="deleteTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTeacherModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the teacher <span id="teacherName"></span>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" action="teachers.php">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="teacher_id" id="deleteTeacherId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Teacher</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#teachersTable').DataTable({
        "order": [[1, "asc"]],
        "language": {
            "search": "Search teachers:",
            "lengthMenu": "Show _MENU_ teachers per page",
            "info": "Showing _START_ to _END_ of _TOTAL_ teachers",
            "infoEmpty": "Showing 0 to 0 of 0 teachers",
            "infoFiltered": "(filtered from _MAX_ total teachers)"
        }
    });
});

// Form validation
(function() {
    'use strict';
    
    var forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
})();

// Confirm delete function
function confirmDelete(teacherId, teacherName) {
    document.getElementById('teacherName').textContent = teacherName;
    document.getElementById('deleteTeacherId').value = teacherId;
    
    var deleteModal = new bootstrap.Modal(document.getElementById('deleteTeacherModal'));
    deleteModal.show();
}
</script>

<?php include 'includes/footer.php'; ?> 