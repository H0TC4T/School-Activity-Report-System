<?php
/**
 * Teacher Groups Management Page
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
$groups = [];
$edit_group = null;
$group_members = [];
$available_teachers = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add/Edit group form
    if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
        $group_name = isset($_POST['group_name']) ? trim($_POST['group_name']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        
        // Basic validation
        if (empty($group_name)) {
            $errors[] = 'Group name is required';
        }
        
        // If editing, get the group ID
        $edit_id = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
        
        // Check if group name already exists (except for current group if editing)
        if (empty($errors)) {
            $group_name_check = clean_input($group_name);
            $query = "SELECT id FROM teacher_groups WHERE group_name = '$group_name_check'";
            if ($edit_id > 0) {
                $query .= " AND id != $edit_id";
            }
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                $errors[] = 'Group name already exists';
            }
        }
        
        // If no errors, add or update group
        if (empty($errors)) {
            $group_name = clean_input($group_name);
            $description = clean_input($description);
            
            if ($_POST['action'] === 'add') {
                // Add new group
                $result = create_teacher_group($group_name, $description);
                
                if ($result) {
                    $success[] = 'Group added successfully';
                    // Redirect to edit the new group to add members
                    header('Location: groups.php?action=edit&id=' . $result);
                    exit;
                } else {
                    $errors[] = 'Failed to add group: ' . $conn->error;
                }
            } else {
                // Update existing group
                $query = "UPDATE teacher_groups SET 
                          group_name = '$group_name',
                          description = '$description'
                          WHERE id = $edit_id";
                          
                if ($conn->query($query)) {
                    $success[] = 'Group updated successfully';
                } else {
                    $errors[] = 'Failed to update group: ' . $conn->error;
                }
            }
        }
    }
    
    // Add member to group
    elseif (isset($_POST['action']) && $_POST['action'] === 'add_member') {
        $group_id = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        $teacher_id = isset($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : 0;
        
        if ($group_id > 0 && $teacher_id > 0) {
            // Check if teacher is already in group
            $query = "SELECT id FROM group_members WHERE group_id = $group_id AND teacher_id = $teacher_id";
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0) {
                $errors[] = 'Teacher is already a member of this group';
            } else {
                // Add teacher to group
                $result = add_teacher_to_group($group_id, $teacher_id);
                
                if ($result) {
                    $success[] = 'Teacher added to group successfully';
                } else {
                    $errors[] = 'Failed to add teacher to group: ' . $conn->error;
                }
            }
        } else {
            $errors[] = 'Invalid group or teacher ID';
        }
    }
    
    // Remove member from group
    elseif (isset($_POST['action']) && $_POST['action'] === 'remove_member') {
        $group_id = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        $teacher_id = isset($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : 0;
        
        if ($group_id > 0 && $teacher_id > 0) {
            // Remove teacher from group
            $query = "DELETE FROM group_members WHERE group_id = $group_id AND teacher_id = $teacher_id";
            
            if ($conn->query($query)) {
                $success[] = 'Teacher removed from group successfully';
            } else {
                $errors[] = 'Failed to remove teacher from group: ' . $conn->error;
            }
        } else {
            $errors[] = 'Invalid group or teacher ID';
        }
    }
    
    // Delete group
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $group_id = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        
        if ($group_id > 0) {
            // First delete all group members
            $query = "DELETE FROM group_members WHERE group_id = $group_id";
            $conn->query($query);
            
            // Then delete the group
            $query = "DELETE FROM teacher_groups WHERE id = $group_id";
            
            if ($conn->query($query)) {
                $success[] = 'Group deleted successfully';
            } else {
                $errors[] = 'Failed to delete group: ' . $conn->error;
            }
        } else {
            $errors[] = 'Invalid group ID';
        }
    }
}

// Handle edit request
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    
    // Get group information
    $query = "SELECT * FROM teacher_groups WHERE id = $edit_id";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $edit_group = $result->fetch_assoc();
        
        // Get group members
        $group_members = get_group_teachers($edit_id);
        
        // Get available teachers (not in this group)
        $member_ids = [];
        foreach ($group_members as $member) {
            $member_ids[] = $member['id'];
        }
        
        $query = "SELECT * FROM teachers ORDER BY last_name, first_name";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                if (!in_array($row['id'], $member_ids)) {
                    $available_teachers[] = $row;
                }
            }
        }
    } else {
        $errors[] = 'Group not found';
    }
}

// Get all groups
$query = "SELECT tg.*, COUNT(gm.teacher_id) as member_count 
          FROM teacher_groups tg
          LEFT JOIN group_members gm ON tg.id = gm.group_id
          GROUP BY tg.id
          ORDER BY tg.group_name";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $groups[] = $row;
    }
}

// Set page title and header
$page_title = 'Manage Teacher Groups';
$page_header = 'Manage Teacher Groups';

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
    <!-- Group Form -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><?php echo $edit_group ? 'Edit Group' : 'Add New Group'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="groups.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $edit_group ? 'edit' : 'add'; ?>">
                    <?php if ($edit_group): ?>
                        <input type="hidden" name="edit_id" value="<?php echo $edit_group['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="group_name" class="form-label">Group Name</label>
                        <input type="text" class="form-control" id="group_name" name="group_name" value="<?php echo $edit_group ? htmlspecialchars($edit_group['group_name']) : ''; ?>" required>
                        <div class="invalid-feedback">Group name is required</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_group ? htmlspecialchars($edit_group['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $edit_group ? 'Update Group' : 'Add Group'; ?>
                        </button>
                        
                        <?php if ($edit_group): ?>
                            <a href="groups.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel Edit
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($edit_group): ?>
            <!-- Add Member Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Add Member to Group</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($available_teachers)): ?>
                        <div class="alert alert-info mb-0">
                            All teachers are already members of this group.
                        </div>
                    <?php else: ?>
                        <form method="POST" action="groups.php">
                            <input type="hidden" name="action" value="add_member">
                            <input type="hidden" name="group_id" value="<?php echo $edit_group['id']; ?>">
                            
                            <div class="mb-3">
                                <label for="teacher_id" class="form-label">Select Teacher</label>
                                <select class="form-select" id="teacher_id" name="teacher_id" required>
                                    <option value="">-- Select Teacher --</option>
                                    <?php foreach ($available_teachers as $teacher): ?>
                                        <option value="<?php echo $teacher['id']; ?>">
                                            <?php echo htmlspecialchars($teacher['last_name'] . ', ' . $teacher['first_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-user-plus me-2"></i>Add to Group
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-8">
        <?php if ($edit_group): ?>
            <!-- Group Members -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Group Members: <?php echo htmlspecialchars($edit_group['group_name']); ?></h5>
                    <span class="badge bg-primary"><?php echo count($group_members); ?> Members</span>
                </div>
                <div class="card-body">
                    <?php if (empty($group_members)): ?>
                        <div class="alert alert-info mb-0">
                            This group has no members yet. Add teachers using the form on the left.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="groupMembersTable">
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
                                    <?php foreach ($group_members as $member): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($member['teacher_id']); ?></td>
                                            <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($member['email']); ?></td>
                                            <td>
                                                <?php if ($member['is_admin'] == 1): ?>
                                                    <span class="badge bg-danger">Administrator</span>
                                                <?php else: ?>
                                                    <span class="badge bg-primary">Teacher</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <form method="POST" action="groups.php" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this teacher from the group?');">
                                                    <input type="hidden" name="action" value="remove_member">
                                                    <input type="hidden" name="group_id" value="<?php echo $edit_group['id']; ?>">
                                                    <input type="hidden" name="teacher_id" value="<?php echo $member['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Remove from Group">
                                                        <i class="fas fa-user-minus"></i>
                                                    </button>
                                                </form>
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
        
        <!-- Groups List -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Teacher Groups</h5>
            </div>
            <div class="card-body">
                <?php if (empty($groups)): ?>
                    <div class="alert alert-info mb-0">
                        No teacher groups found. Create a new group using the form on the left.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="groupsTable">
                            <thead>
                                <tr>
                                    <th>Group Name</th>
                                    <th>Description</th>
                                    <th>Members</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($groups as $group): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                                        <td><?php echo htmlspecialchars($group['description']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $group['member_count']; ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="groups.php?action=edit&id=<?php echo $group['id']; ?>" class="btn btn-primary" title="Edit Group">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-danger" title="Delete Group" 
                                                        onclick="confirmDelete(<?php echo $group['id']; ?>, '<?php echo htmlspecialchars($group['group_name']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

<!-- Delete Group Modal -->
<div class="modal fade" id="deleteGroupModal" tabindex="-1" aria-labelledby="deleteGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteGroupModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the group <span id="groupName"></span>?</p>
                <p class="text-danger">This will also remove all teachers from this group. This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" action="groups.php">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="group_id" id="deleteGroupId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Group</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize DataTables
$(document).ready(function() {
    $('#groupsTable').DataTable({
        "order": [[0, "asc"]],
        "language": {
            "search": "Search groups:",
            "lengthMenu": "Show _MENU_ groups per page",
            "info": "Showing _START_ to _END_ of _TOTAL_ groups",
            "infoEmpty": "Showing 0 to 0 of 0 groups",
            "infoFiltered": "(filtered from _MAX_ total groups)"
        }
    });
    
    if ($('#groupMembersTable').length) {
        $('#groupMembersTable').DataTable({
            "order": [[1, "asc"]],
            "language": {
                "search": "Search members:",
                "lengthMenu": "Show _MENU_ members per page",
                "info": "Showing _START_ to _END_ of _TOTAL_ members",
                "infoEmpty": "Showing 0 to 0 of 0 members",
                "infoFiltered": "(filtered from _MAX_ total members)"
            }
        });
    }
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
function confirmDelete(groupId, groupName) {
    document.getElementById('groupName').textContent = groupName;
    document.getElementById('deleteGroupId').value = groupId;
    
    var deleteModal = new bootstrap.Modal(document.getElementById('deleteGroupModal'));
    deleteModal.show();
}
</script>

<?php include 'includes/footer.php'; ?> 