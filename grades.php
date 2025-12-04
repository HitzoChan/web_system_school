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

// If a class is selected, get students and their grades
$students = null;
$grades = null;
if ($selected_class) {
    // Verify the class belongs to this teacher
    $class_check = $conn->prepare("SELECT id FROM classes WHERE id = ? AND teacher_id = ?");
    $class_check->bind_param("ii", $selected_class, $teacher_id);
    $class_check->execute();
    if ($class_check->get_result()->num_rows === 0) {
        $error = "You don't have access to this class.";
        $selected_class = null;
    } else {
        // Get students and their most recent grades for this class
        $students_query = "
            SELECT s.id, s.student_id, s.name,
                   COALESCE(latest_grades.grade, '') as grade,
                   COALESCE(latest_grades.term, '') as term,
                   latest_grades.date_recorded
            FROM students s
            LEFT JOIN (
                SELECT g1.*
                FROM grades g1
                INNER JOIN (
                    SELECT student_id, class_id, MAX(date_recorded) as max_date
                    FROM grades
                    WHERE class_id = ?
                    GROUP BY student_id, class_id
                ) g2 ON g1.student_id = g2.student_id AND g1.class_id = g2.class_id AND g1.date_recorded = g2.max_date
            ) latest_grades ON s.id = latest_grades.student_id
            WHERE s.status = 'active'
            ORDER BY s.name
        ";
        $stmt = $conn->prepare($students_query);
        $stmt->bind_param("i", $selected_class);
        $stmt->execute();
        $students = $stmt->get_result();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grades'])) {
    if (!$selected_class) {
        $error = "Please select a class first.";
    } else {
        $grades_data = $_POST['grades'] ?? [];
        $terms = $_POST['terms'] ?? [];
        $success_count = 0;

        foreach ($grades_data as $student_id => $grade) {
            $term = $terms[$student_id] ?? '';
            $grade = trim($grade);

            if (!empty($grade) && !empty($term)) {
                // Check if grade already exists
                $check_stmt = $conn->prepare("SELECT id FROM grades WHERE student_id = ? AND class_id = ? AND term = ?");
                $check_stmt->bind_param("iis", $student_id, $selected_class, $term);
                $check_stmt->execute();
                $existing = $check_stmt->get_result()->fetch_assoc();

                if ($existing) {
                    // Update existing grade
                    $update_stmt = $conn->prepare("UPDATE grades SET grade = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $grade, $existing['id']);
                    if ($update_stmt->execute()) {
                        $success_count++;
                    }
                } else {
                    // Insert new grade
                    $insert_stmt = $conn->prepare("INSERT INTO grades (student_id, class_id, grade, term) VALUES (?, ?, ?, ?)");
                    $insert_stmt->bind_param("iiss", $student_id, $selected_class, $grade, $term);
                    if ($insert_stmt->execute()) {
                        $success_count++;
                    }
                }
            }
        }

        if ($success_count > 0) {
            $message = "Grades saved successfully for $success_count students!";
        } else {
            $error = "No grades were saved. Please check your input.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grades - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .grade-input { width: 80px; }
        .term-select { width: 120px; }
        .grade-high { background-color: #d4edda; }
        .grade-medium { background-color: #fff3cd; }
        .grade-low { background-color: #f8d7da; }
    </style>
</head>
<body>
    <?php include 'sidebar_teacher.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-graduation-cap me-2 text-teal"></i>Manage Grades</h2>
            <div>
                <a href="my_classes.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to Classes
                </a>
                <a href="attendance.php" class="btn btn-outline-primary">
                    <i class="fas fa-calendar-check me-2"></i>Attendance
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
                            <?php
                            $classes_result->data_seek(0); // Reset pointer
                            while ($class = $classes_result->fetch_assoc()):
                            ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name']); ?> - <?php echo htmlspecialchars($class['subject']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <p class="text-muted mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Select a class to manage student grades
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($selected_class && $students): ?>
            <!-- Grades Form -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Student Grades</h5>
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
                                        <th>Term</th>
                                        <th>Grade</th>
                                        <th>Last Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $students->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td>
                                                <select class="form-select term-select" name="terms[<?php echo $student['id']; ?>]">
                                                    <option value="">Select Semester</option>
                                                    <option value="1st Semester 2024-2025" <?php echo ($student['term'] === '1st Semester 2024-2025') ? 'selected' : ''; ?>>1st Semester 2024-2025</option>
                                                    <option value="2nd Semester 2024-2025" <?php echo ($student['term'] === '2nd Semester 2024-2025') ? 'selected' : ''; ?>>2nd Semester 2024-2025</option>
                                                    <option value="Summer 2025" <?php echo ($student['term'] === 'Summer 2025') ? 'selected' : ''; ?>>Summer 2025</option>
                                                    <option value="1st Semester 2025-2026" <?php echo ($student['term'] === '1st Semester 2025-2026') ? 'selected' : ''; ?>>1st Semester 2025-2026</option>
                                                    <option value="2nd Semester 2025-2026" <?php echo ($student['term'] === '2nd Semester 2025-2026') ? 'selected' : ''; ?>>2nd Semester 2025-2026</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control grade-input <?php
                                                    $grade_val = is_numeric($student['grade']) ? floatval($student['grade']) : 0;
                                                    if ($grade_val >= 90) echo 'grade-high';
                                                    elseif ($grade_val >= 70) echo 'grade-medium';
                                                    elseif ($grade_val > 0) echo 'grade-low';
                                                ?>" name="grades[<?php echo $student['id']; ?>]" value="<?php echo htmlspecialchars($student['grade']); ?>" placeholder="e.g., 1.0, 2.5, A, B+">
                                            </td>
                                            <td>
                                                <?php echo $student['date_recorded'] ? date('M d, Y', strtotime($student['date_recorded'])) : 'Never'; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    College Grading: 1.0 (Excellent), 1.25-1.75 (Very Good), 2.0-2.75 (Good), 3.0 (Passing), 5.0 (Failed)
                                </small>
                            </div>
                            <button type="submit" name="save_grades" class="btn btn-teal">
                                <i class="fas fa-save me-2"></i>Save All Grades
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
                    <p class="text-muted">There are no active students in this class.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-color grade inputs based on value
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('grade-input')) {
                const value = parseFloat(e.target.value) || 0;
                e.target.classList.remove('grade-high', 'grade-medium', 'grade-low');
                if (value >= 90) {
                    e.target.classList.add('grade-high');
                } else if (value >= 70) {
                    e.target.classList.add('grade-medium');
                } else if (value > 0) {
                    e.target.classList.add('grade-low');
                }
            }
        });
    </script>
</body>
</html>
