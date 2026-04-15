<?php
/**
 * Students Management Page
 * 
 * This page allows users to view, add, edit, and delete student records.
 */

// Include necessary files
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Check if user is logged in
require_login();

// Initialize variables
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success_message = '';
$current_teacher_id = get_current_user_id();

// Student data for form
$student = [
    'id' => '',
    'student_id' => '',
    'first_name' => '',
    'last_name' => '',
    'class' => '',
    'email' => ''
];

// Add new fields to student array for form
$student = array_merge([
    'gender' => '',
    'race' => '',
    'religion' => '',
    'chinese_name' => ''
], $student);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add or edit student
    if (isset($_POST['save_student'])) {
        $student_unique_id = isset($_POST['student_id']) ? clean_input($_POST['student_id']) : '';
        $first_name = isset($_POST['first_name']) ? clean_input($_POST['first_name']) : '';
        $last_name = isset($_POST['last_name']) ? clean_input($_POST['last_name']) : '';
        $class = isset($_POST['class']) ? clean_input($_POST['class']) : '';
        $email = isset($_POST['email']) ? clean_input($_POST['email']) : '';
        
        $gender = isset($_POST['gender']) ? clean_input($_POST['gender']) : '';
        $race = isset($_POST['race']) ? clean_input($_POST['race']) : '';
        $religion = isset($_POST['religion']) ? clean_input($_POST['religion']) : '';
        $chinese_name = isset($_POST['chinese_name']) ? clean_input($_POST['chinese_name']) : '';
        
        // Validate form data
        if (empty($student_unique_id)) {
            $errors[] = 'Student ID is required';
        }
        if (empty($first_name)) {
            $errors[] = 'First name is required';
        }
        if (empty($last_name)) {
            $errors[] = 'Last name is required';
        }
        
        // Check for duplicate student ID (when adding new student or changing ID)
        $check_query = "SELECT id FROM students WHERE student_id = '$student_unique_id'";
        if ($student_id > 0) {
            $check_query .= " AND id != $student_id";
        }
        $check_result = $conn->query($check_query);
        if ($check_result && $check_result->num_rows > 0) {
            $errors[] = "Student ID '$student_unique_id' already exists";
        }
        
        // If no errors, proceed with save
        if (empty($errors)) {
            // Update existing student
            if ($student_id > 0) {
                $query = "UPDATE students SET 
                          student_id = '$student_unique_id',
                          first_name = '$first_name', 
                          last_name = '$last_name', 
                          class = '$class', 
                          email = '$email',
                          gender = '$gender',
                          race = '$race',
                          religion = '$religion',
                          chinese_name = '$chinese_name'
                          WHERE id = $student_id";
                
                if ($conn->query($query)) {
                    $success_message = 'Student updated successfully';
                    $_SESSION['flash_message'] = $success_message;
                    $_SESSION['flash_type'] = 'success';
                    header('Location: students.php');
                    exit;
                } else {
                    $errors[] = 'Error updating student: ' . $conn->error;
                }
            } else {
                // Add new student
                $id = add_student($student_unique_id, $first_name, $last_name, $class, $email, $gender, $race, $religion, $chinese_name);
                if ($id) {
                    $success_message = 'Student added successfully';
                    $_SESSION['flash_message'] = $success_message;
                    $_SESSION['flash_type'] = 'success';
                    header('Location: students.php');
                    exit;
                } else {
                    $errors[] = 'Error adding student: ' . $conn->error;
                }
            }
        }
        
        // If there were errors, repopulate the form
        if (!empty($errors)) {
            $student = [
                'id' => $student_id,
                'student_id' => $student_unique_id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'class' => $class,
                'email' => $email,
                'gender' => $gender,
                'race' => $race,
                'religion' => $religion,
                'chinese_name' => $chinese_name
            ];
        }
    }
    
    // Delete student
    if (isset($_POST['delete_student'])) {
        $delete_id = isset($_POST['delete_id']) ? (int)$_POST['delete_id'] : 0;
        
        if ($delete_id > 0) {
            // First check if student has any activities
            $check_activities_query = "SELECT COUNT(*) as count FROM activity_participants WHERE student_id = $delete_id";
            $check_result = $conn->query($check_activities_query);
            $has_activities = false;
            
            if ($check_result && $check_result->num_rows > 0) {
                $row = $check_result->fetch_assoc();
                $has_activities = ($row['count'] > 0);
            }
            
            if ($has_activities && !isset($_POST['confirm_delete'])) {
                // Show confirmation dialog
                $errors[] = 'This student has activities associated with them. Deleting will remove the student from all activities.';
                $student_id = $delete_id;
                $action = 'delete';
            } else {
                // Delete student's activities first
                $delete_activities_query = "DELETE FROM activity_participants WHERE student_id = $delete_id";
                $conn->query($delete_activities_query);
                
                // Then delete the student
                $delete_query = "DELETE FROM students WHERE id = $delete_id";
                if ($conn->query($delete_query)) {
                    $success_message = 'Student deleted successfully';
                    $_SESSION['flash_message'] = $success_message;
                    $_SESSION['flash_type'] = 'success';
                    header('Location: students.php');
                    exit;
                } else {
                    $errors[] = 'Error deleting student: ' . $conn->error;
                }
            }
        } else {
            $errors[] = 'Invalid student ID';
        }
    }
}

// Get student data if editing
if ($action === 'edit' && $student_id > 0) {
    $query = "SELECT * FROM students WHERE id = $student_id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $student = $result->fetch_assoc();
    } else {
        $_SESSION['flash_message'] = 'Student not found';
        $_SESSION['flash_type'] = 'danger';
        header('Location: students.php');
        exit;
    }
} elseif ($action === 'delete' && $student_id > 0) {
    // Get student info for delete confirmation
    $query = "SELECT * FROM students WHERE id = $student_id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $student = $result->fetch_assoc();
    } else {
        $_SESSION['flash_message'] = 'Student not found';
        $_SESSION['flash_type'] = 'danger';
        header('Location: students.php');
        exit;
    }
}

// Get filters for student list
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$filter_class = isset($_GET['class']) ? clean_input($_GET['class']) : '';
$sort_by = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'name';

// Build query for student list
$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(student_id LIKE '%$search%' OR first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR CONCAT(first_name, ' ', last_name) LIKE '%$search%')";
}

if (!empty($filter_class)) {
    $where_clauses[] = "class = '$filter_class'";
}

$where = "";
if (!empty($where_clauses)) {
    $where = "WHERE " . implode(" AND ", $where_clauses);
}

// Set order by clause
switch ($sort_by) {
    case 'id':
        $order_by = "ORDER BY student_id ASC";
        break;
    case 'name':
        $order_by = "ORDER BY last_name ASC, first_name ASC";
        break;
    case 'class':
        $order_by = "ORDER BY class ASC, last_name ASC";
        break;
    default:
        $order_by = "ORDER BY last_name ASC, first_name ASC";
}

// Get the student list
$query = "SELECT * FROM students $where $order_by";
$result = $conn->query($query);

$students = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get all unique classes for filter dropdown
$classes = [];
$class_query = "SELECT DISTINCT class FROM students WHERE class != '' ORDER BY class ASC";
$class_result = $conn->query($class_query);
if ($class_result && $class_result->num_rows > 0) {
    while ($row = $class_result->fetch_assoc()) {
        $classes[] = $row['class'];
    }
}

// Set page title based on action
switch ($action) {
    case 'add':
        $page_title = 'Add Student';
        break;
    case 'edit':
        $page_title = 'Edit Student';
        break;
    case 'delete':
        $page_title = 'Delete Student';
        break;
    default:
        $page_title = 'Students';
}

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
    
    <?php if ($action === 'add' || $action === 'edit'): ?>
        <!-- Student Form -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-user-graduate"></i>
                <?php echo ($action === 'add') ? 'Add New Student' : 'Edit Student'; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?php echo ($action === 'edit') ? "students.php?action=edit&id=$student_id" : 'students.php?action=add'; ?>" class="needs-validation" novalidate>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="student_id" class="form-label required">Student ID</label>
                            <input type="text" class="form-control" id="student_id" name="student_id" value="<?php echo htmlspecialchars($student['student_id']); ?>" required>
                            <div class="invalid-feedback">Please enter a student ID.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="class" class="form-label">Class/Grade</label>
                            <input type="text" class="form-control" id="class" name="class" value="<?php echo htmlspecialchars($student['class']); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label required">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                            <div class="invalid-feedback">Please enter a first name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label required">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                            <div class="invalid-feedback">Please enter a last name.</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>">
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="gender" class="form-label">Jantina / Gender</label>
                            <select class="form-control" id="gender" name="gender">
                                <option value="">Pilih / Select</option>
                                <option value="L" <?php if ($student['gender'] === 'L') echo 'selected'; ?>>Lelaki (L) / Male</option>
                                <option value="P" <?php if ($student['gender'] === 'P') echo 'selected'; ?>>Perempuan (P) / Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="race" class="form-label">Bangsa / Race</label>
                            <select class="form-control" id="race" name="race">
                                <option value="">Pilih / Select</option>
                                <option value="Melayu" <?php if ($student['race'] === 'Melayu') echo 'selected'; ?>>Melayu / Malay</option>
                                <option value="Cina" <?php if ($student['race'] === 'Cina') echo 'selected'; ?>>Cina / Chinese</option>
                                <option value="India" <?php if ($student['race'] === 'India') echo 'selected'; ?>>India / Indian</option>
                                <option value="Lain-lain" <?php if ($student['race'] === 'Lain-lain') echo 'selected'; ?>>Lain-lain / Others</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="religion" class="form-label">Agama</label>
                            <select class="form-control" id="religion" name="religion">
                                <option value="">Pilih</option>
                                <option value="Islam" <?php if ($student['religion'] === 'Islam') echo 'selected'; ?>>Islam</option>
                                <option value="Buddha" <?php if ($student['religion'] === 'Buddha') echo 'selected'; ?>>Buddha</option>
                                <option value="Hindu" <?php if ($student['religion'] === 'Hindu') echo 'selected'; ?>>Hindu</option>
                                <option value="Kristian" <?php if ($student['religion'] === 'Kristian') echo 'selected'; ?>>Kristian</option>
                                <option value="Lain-lain" <?php if ($student['religion'] === 'Lain-lain') echo 'selected'; ?>>Lain-lain</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="chinese_name" class="form-label">中文名字 / Chinese Name (optional)</label>
                            <input type="text" class="form-control" id="chinese_name" name="chinese_name" value="<?php echo htmlspecialchars($student['chinese_name']); ?>">
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="students.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" name="save_student" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo ($action === 'add') ? 'Add Student' : 'Save Changes'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php elseif ($action === 'delete'): ?>
        <!-- Delete Confirmation -->
        <div class="card mb-4">
            <div class="card-header bg-danger text-white">
                <i class="fas fa-exclamation-triangle"></i>
                Delete Student
            </div>
            <div class="card-body">
                <p>Are you sure you want to delete the following student?</p>
                
                <div class="alert alert-warning">
                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                    <br>
                    <span>Student ID: <?php echo htmlspecialchars($student['student_id']); ?></span>
                    <?php if (!empty($student['class'])): ?>
                        <br>
                        <span>Class: <?php echo htmlspecialchars($student['class']); ?></span>
                    <?php endif; ?>
                </div>
                
                <p class="text-danger"><strong>Warning:</strong> This action cannot be undone. All activities associated with this student will also be removed.</p>
                
                <form method="POST" action="students.php">
                    <input type="hidden" name="delete_id" value="<?php echo $student_id; ?>">
                    <input type="hidden" name="confirm_delete" value="1">
                    
                    <div class="d-flex justify-content-between">
                        <a href="students.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" name="delete_student" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Confirm Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- Students List -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-table"></i>
                    Students List
                </div>
                <div class="d-flex gap-2">
                    <a href="students.php?action=add" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add Student
                    </a>
                    <a href="import_students.php" class="btn btn-success btn-sm">
                        <i class="fas fa-file-import"></i> Import Students
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Search and Filters -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <form method="GET" action="students.php" class="row g-3">
                            <!-- Search -->
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" class="form-control" placeholder="Search by ID or name..." name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-outline-secondary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Class Filter -->
                            <div class="col-md-3">
                                <select class="form-select" name="class" onchange="this.form.submit()">
                                    <option value="">All Classes</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo $class; ?>" <?php echo $filter_class === $class ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Sort By -->
                            <div class="col-md-2">
                                <select class="form-select" name="sort" onchange="this.form.submit()">
                                    <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Sort by Name</option>
                                    <option value="id" <?php echo $sort_by === 'id' ? 'selected' : ''; ?>>Sort by ID</option>
                                    <option value="class" <?php echo $sort_by === 'class' ? 'selected' : ''; ?>>Sort by Class</option>
                                </select>
                            </div>
                            
                            <!-- Clear Filters -->
                            <div class="col-md-1">
                                <a href="students.php" class="btn btn-outline-secondary w-100" title="Clear filters">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Students Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($students) > 0): ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-warning" data-bs-toggle="tooltip" title="Edit Student">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="students.php?action=delete&id=<?php echo $student['id']; ?>" class="btn btn-danger" data-bs-toggle="tooltip" title="Delete Student">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <a href="view_student_activities.php?id=<?php echo $student['id']; ?>" class="btn btn-info" data-bs-toggle="tooltip" title="View Activities">
                                                    <i class="fas fa-calendar-alt"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No students found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination (if you have many students) -->
                <?php if (count($students) > 30): ?>
                <nav>
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled"><a class="page-link" href="#">Previous</a></li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item"><a class="page-link" href="#">Next</a></li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- JavaScript for Form Validation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>