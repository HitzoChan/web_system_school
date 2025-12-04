<?php
require_once 'config.php';
requireRole('admin');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_class'])) {
        $class_name = trim($_POST['class_name']);
        $subject = trim($_POST['subject']);
        $teacher_id = $_POST['teacher_id'];

        if (!empty($class_name) && !empty($subject)) {
            $teacher_id_value = empty($teacher_id) ? null : $teacher_id;
            $stmt = $conn->prepare("INSERT INTO classes (class_name, subject, teacher_id) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $class_name, $subject, $teacher_id_value);

            if ($stmt->execute()) {
                $message = "Class added successfully!";
            } else {
                $error = "Error adding class: " . $conn->error;
            }
        } else {
            $error = "Please fill in all required fields.";
        }
    } elseif (isset($_POST['edit_class'])) {
        $class_id = $_POST['class_id'];
        $class_name = trim($_POST['class_name']);
        $subject = trim($_POST['subject']);
        $teacher_id = $_POST['teacher_id'];

        if (!empty($class_name) && !empty($subject)) {
            $teacher_id_value = empty($teacher_id) ? null : $teacher_id;
            $stmt = $conn->prepare("UPDATE classes SET class_name = ?, subject = ?, teacher_id = ? WHERE id = ?");
            $stmt->bind_param("ssii", $class_name, $subject, $teacher_id_value, $class_id);

            if ($stmt->execute()) {
                $message = "Class updated successfully!";
            } else {
                $error = "Error updating class: " . $conn->error;
            }
        } else {
            $error = "Please fill in all required fields.";
        }
    } elseif (isset($_POST['delete_class'])) {
        $class_id = $_POST['class_id'];

        // Check if class has students or grades before deleting
        $check_students = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE class_id = ?");
        $check_students->bind_param("i", $class_id);
        $check_students->execute();
        $has_data = $check_students->get_result()->fetch_assoc()['count'] > 0;

        if ($has_data) {
            $error = "Cannot delete class with existing attendance/grade data. Please remove all associated data first.";
        } else {
            $stmt = $conn->prepare("DELETE FROM classes WHERE id = ?");
            $stmt->bind_param("i", $class_id);

            if ($stmt->execute()) {
                $message = "Class deleted successfully!";
            } else {
                $error = "Error deleting class: " . $conn->error;
            }
        }
    }
}

// Get all classes with teacher info
$classes = $conn->query("
    SELECT c.*, u.name as teacher_name
    FROM classes c
    LEFT JOIN users u ON c.teacher_id = u.id
    ORDER BY c.class_name
");

// Get teachers for dropdown
$teachers = $conn->query("SELECT id, name FROM users WHERE role = 'teacher' ORDER BY name");

// Get statistics
$total_classes = $classes->num_rows;
$assigned_classes = $conn->query("SELECT COUNT(*) as count FROM classes WHERE teacher_id IS NOT NULL")->fetch_assoc()['count'] ?? 0;
$unassigned_classes = $total_classes - $assigned_classes;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Management - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .table th { background-color: #00bcd4; color: white; border: none; }
        .table td { vertical-align: middle; }
        .badge-assigned { background-color: #28a745; }
        .badge-unassigned { background-color: #6c757d; }
        .modal-content { border-radius: 15px; }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
    </style>
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-chalkboard me-2 text-teal"></i>Class Management</h2>
            <button class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#addClassModal">
                <i class="fas fa-plus me-2"></i>Add Class
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-chalkboard fa-2x mb-2"></i>
                        <h4><?php echo $total_classes; ?></h4>
                        <p class="mb-0">Total Classes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-user-graduate fa-2x mb-2"></i>
                        <h4><?php echo $assigned_classes; ?></h4>
                        <p class="mb-0">Assigned to Teachers</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-question-circle fa-2x mb-2"></i>
                        <h4><?php echo $unassigned_classes; ?></h4>
                        <p class="mb-0">Unassigned Classes</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Classes Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Classes</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Class Name</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($classes && $classes->num_rows > 0): ?>
                                <?php while ($class = $classes->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($class['class_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($class['subject']); ?></td>
                                        <td><?php echo htmlspecialchars($class['teacher_name'] ?: 'Not Assigned'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $class['teacher_id'] ? 'badge-assigned' : 'badge-unassigned'; ?>">
                                                <?php echo $class['teacher_id'] ? 'Assigned' : 'Unassigned'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['class_name']); ?>', '<?php echo htmlspecialchars($class['subject']); ?>', '<?php echo $class['teacher_id']; ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['class_name']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="fas fa-chalkboard fa-2x mb-2"></i><br>
                                        No classes found. Add your first class to get started.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Class Modal -->
    <div class="modal fade" id="addClassModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Class</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="add_class_name" class="form-label">Class Name *</label>
                            <input type="text" class="form-control" id="add_class_name" name="class_name" required placeholder="e.g., Math 101, English Literature">
                        </div>
                        <div class="mb-3">
                            <label for="add_subject" class="form-label">Subject *</label>
                            <input type="text" class="form-control" id="add_subject" name="subject" required placeholder="e.g., Mathematics, English, Science">
                        </div>
                        <div class="mb-3">
                            <label for="add_teacher_id" class="form-label">Assign Teacher (Optional)</label>
                            <select class="form-control" id="add_teacher_id" name="teacher_id">
                                <option value="">Select Teacher</option>
                                <?php
                                $teachers->data_seek(0);
                                while ($teacher = $teachers->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_class" class="btn btn-teal">Add Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Class Modal -->
    <div class="modal fade" id="editClassModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Class</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" id="edit_class_id" name="class_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_class_name" class="form-label">Class Name *</label>
                            <input type="text" class="form-control" id="edit_class_name" name="class_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_subject" class="form-label">Subject *</label>
                            <input type="text" class="form-control" id="edit_subject" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_teacher_id" class="form-label">Assign Teacher (Optional)</label>
                            <select class="form-control" id="edit_teacher_id" name="teacher_id">
                                <option value="">Select Teacher</option>
                                <?php
                                $teachers->data_seek(0);
                                while ($teacher = $teachers->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_class" class="btn btn-teal">Update Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Class Modal -->
    <div class="modal fade" id="deleteClassModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Class</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" id="delete_class_id" name="class_id">
                    <div class="modal-body">
                        <p>Are you sure you want to delete class <strong id="delete_class_name"></strong>?</p>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            This will permanently remove the class. Make sure no attendance or grades are recorded for this class.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_class" class="btn btn-danger">Delete Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editClass(id, className, subject, teacherId) {
            document.getElementById('edit_class_id').value = id;
            document.getElementById('edit_class_name').value = className;
            document.getElementById('edit_subject').value = subject;
            document.getElementById('edit_teacher_id').value = teacherId || '';
            new bootstrap.Modal(document.getElementById('editClassModal')).show();
        }

        function deleteClass(id, className) {
            document.getElementById('delete_class_id').value = id;
            document.getElementById('delete_class_name').textContent = className;
            new bootstrap.Modal(document.getElementById('deleteClassModal')).show();
        }
    </script>
</body>
</html>
