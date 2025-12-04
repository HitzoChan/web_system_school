<?php
require_once 'config.php';
requireRole('teacher');

$message = '';
$error = '';

$teacher_id = $_SESSION['user_id'];
$selected_class = $_GET['class_id'] ?? null;

// Get teacher's classes
$classes = $conn->prepare("SELECT id, class_name, subject FROM classes WHERE teacher_id = ? ORDER BY class_name");
$classes->bind_param("i", $teacher_id);
$classes->execute();
$classes_result = $classes->get_result();

// If a class is selected, get students and today's attendance
$students = null;
$today_attendance = null;
if ($selected_class) {
    // Verify the class belongs to this teacher
    $class_check = $conn->prepare("SELECT id FROM classes WHERE id = ? AND teacher_id = ?");
    $class_check->bind_param("ii", $selected_class, $teacher_id);
    $class_check->execute();
    if ($class_check->get_result()->num_rows === 0) {
        $error = "You don't have access to this class.";
        $selected_class = null;
    } else {
        // Get students in this class (for now, we'll show all students since we don't have a direct relationship)
        // In a real system, you'd have a student_classes table
        $students = $conn->query("SELECT id, student_id, name FROM students WHERE status = 'active' ORDER BY name");

        // Get today's attendance for this class
        $today = date('Y-m-d');
        $attendance_stmt = $conn->prepare("SELECT student_id, status FROM attendance WHERE class_id = ? AND date = ?");
        $attendance_stmt->bind_param("is", $selected_class, $today);
        $attendance_stmt->execute();
        $today_attendance = $attendance_stmt->get_result();

        // Convert to associative array for easy lookup
        $attendance_data = [];
        while ($att = $today_attendance->fetch_assoc()) {
            $attendance_data[$att['student_id']] = $att['status'];
        }
        $today_attendance = $attendance_data;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    if (!$selected_class) {
        $error = "Please select a class first.";
    } else {
        $attendance_data = $_POST['attendance'] ?? [];
        $today = date('Y-m-d');

        // Delete existing attendance for today
        $delete_stmt = $conn->prepare("DELETE FROM attendance WHERE class_id = ? AND date = ?");
        $delete_stmt->bind_param("is", $selected_class, $today);
        $delete_stmt->execute();

        // Insert new attendance records
        $insert_stmt = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, status, recorded_by) VALUES (?, ?, ?, ?, ?)");
        $success_count = 0;

        foreach ($attendance_data as $student_id => $status) {
            $insert_stmt->bind_param("iissi", $student_id, $selected_class, $today, $status, $teacher_id);
            if ($insert_stmt->execute()) {
                $success_count++;
            }
        }

        if ($success_count > 0) {
            $message = "Attendance marked successfully for $success_count students!";
        } else {
            $error = "Error marking attendance.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .attendance-radio { margin: 0 10px; }
        .status-present { background-color: #d4edda; border-color: #c3e6cb; }
        .status-absent { background-color: #f8d7da; border-color: #f5c6cb; }
        .status-late { background-color: #fff3cd; border-color: #ffeaa7; }
    </style>
</head>
<body>
    <?php include 'sidebar_teacher.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calendar-check me-2 text-teal"></i>Class Attendance</h2>
            <div>
                <a href="my_classes.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to Classes
                </a>
                <a href="grades.php" class="btn btn-teal">
                    <i class="fas fa-graduation-cap me-2"></i>Grades
                </a>
            </div>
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

        <!-- Class Selection -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Select Class</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label for="class_id" class="form-label">Choose Class</label>
                        <select class="form-control" id="class_id" name="class_id" onchange="this.form.submit()">
                            <option value="">Select a class...</option>
                            <?php while ($class = $classes_result->fetch_assoc()): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name']); ?> - <?php echo htmlspecialchars($class['subject']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <p class="text-muted mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Select a class to mark attendance for <?php echo date('l, F j, Y'); ?>
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($selected_class && $students): ?>
            <!-- Attendance Form -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Mark Attendance</h5>
                    <span class="badge bg-info"><?php echo $students->num_rows; ?> Students</span>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $students->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <input type="radio" class="btn-check" name="attendance[<?php echo $student['id']; ?>]" id="present_<?php echo $student['id']; ?>" value="present" <?php echo (!isset($today_attendance[$student['id']]) || $today_attendance[$student['id']] === 'present') ? 'checked' : ''; ?>>
                                                    <label class="btn btn-outline-success btn-sm" for="present_<?php echo $student['id']; ?>">Present</label>

                                                    <input type="radio" class="btn-check" name="attendance[<?php echo $student['id']; ?>]" id="absent_<?php echo $student['id']; ?>" value="absent" <?php echo (isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] === 'absent') ? 'checked' : ''; ?>>
                                                    <label class="btn btn-outline-danger btn-sm" for="absent_<?php echo $student['id']; ?>">Absent</label>

                                                    <input type="radio" class="btn-check" name="attendance[<?php echo $student['id']; ?>]" id="late_<?php echo $student['id']; ?>" value="late" <?php echo (isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] === 'late') ? 'checked' : ''; ?>>
                                                    <label class="btn btn-outline-warning btn-sm" for="late_<?php echo $student['id']; ?>">Late</label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <span class="badge bg-success me-2">Present</span>
                                <span class="badge bg-danger me-2">Absent</span>
                                <span class="badge bg-warning">Late</span>
                            </div>
                            <button type="submit" name="mark_attendance" class="btn btn-teal">
                                <i class="fas fa-save me-2"></i>Save Attendance
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php elseif ($selected_class): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-users fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No Students Found</h4>
                    <p class="text-muted">There are no active students to take attendance for.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
