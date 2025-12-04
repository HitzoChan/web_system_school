<?php
require_once 'config.php';
requireRole('teacher');

// Get teacher's classes with correct student count
$teacher_id = $_SESSION['user_id'];
$classes = $conn->prepare("
    SELECT c.*,
           COUNT(DISTINCT enrollment.student_id) as student_count
    FROM classes c
    LEFT JOIN (
        SELECT student_id, class_id FROM grades
        UNION
        SELECT student_id, class_id FROM attendance
    ) enrollment ON c.id = enrollment.class_id
    WHERE c.teacher_id = ?
    GROUP BY c.id
    ORDER BY c.class_name
");
$classes->bind_param("i", $teacher_id);
$classes->execute();
$classes_result = $classes->get_result();

// Get class statistics
$total_classes = $classes_result->num_rows;
$total_students = 0;
$classes_result->data_seek(0); // Reset pointer
while ($class = $classes_result->fetch_assoc()) {
    $total_students += $class['student_count'];
}
$classes_result->data_seek(0); // Reset pointer again
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Classes - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; margin-bottom: 20px; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .class-card { transition: transform 0.3s ease; }
        .class-card:hover { transform: translateY(-5px); }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
    </style>
</head>
<body>
    <?php include 'sidebar_teacher.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-book me-2 text-teal"></i>My Classes</h2>
            <div>
                <a href="attendance.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-calendar-check me-2"></i>Take Attendance
                </a>
                <a href="grades.php" class="btn btn-teal">
                    <i class="fas fa-graduation-cap me-2"></i>Manage Grades
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-book fa-2x mb-2"></i>
                        <h4><?php echo $total_classes; ?></h4>
                        <p class="mb-0">Total Classes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x mb-2"></i>
                        <h4><?php echo $total_students; ?></h4>
                        <p class="mb-0">Total Students</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line fa-2x mb-2"></i>
                        <h4><?php echo $total_classes > 0 ? round($total_students / $total_classes, 1) : 0; ?></h4>
                        <p class="mb-0">Avg Students/Class</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Classes Grid -->
        <div class="row">
            <?php if ($classes_result->num_rows > 0): ?>
                <?php while ($class = $classes_result->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card class-card h-100">
                            <div class="card-header bg-light">
                                <h5 class="mb-0 text-teal">
                                    <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($class['class_name']); ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Subject:</strong> <?php echo htmlspecialchars($class['subject'] ?: 'Not specified'); ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Students:</strong> <?php echo $class['student_count']; ?> enrolled
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="attendance.php?class_id=<?php echo $class['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-calendar-check me-1"></i>Take Attendance
                                    </a>
                                    <a href="grades.php?class_id=<?php echo $class['id']; ?>" class="btn btn-outline-success btn-sm">
                                        <i class="fas fa-graduation-cap me-1"></i>View Grades
                                    </a>
                                    <button class="btn btn-outline-info btn-sm" onclick="viewStudents(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['class_name']); ?>')">
                                        <i class="fas fa-users me-1"></i>View Students
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-book fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No Classes Assigned</h4>
                            <p class="text-muted">You haven't been assigned to any classes yet. Please contact the administrator.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Students Modal -->
    <div class="modal fade" id="studentsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Students in <span id="modalClassName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="studentsList">
                        <div class="text-center">
                            <div class="spinner-border text-teal" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewStudents(classId, className) {
            document.getElementById('modalClassName').textContent = className;
            document.getElementById('studentsList').innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-teal" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;

            fetch(`get_students.php?class_id=${classId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('studentsList').innerHTML = data;
                })
                .catch(error => {
                    document.getElementById('studentsList').innerHTML = '<p class="text-danger">Error loading students.</p>';
                });

            new bootstrap.Modal(document.getElementById('studentsModal')).show();
        }
    </script>
</body>
</html>
