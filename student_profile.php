<?php
require_once 'config.php';
requireRole('registrar');

$student_id = $_GET['id'] ?? '';
if (empty($student_id)) {
    header('Location: student_list.php');
    exit;
}

// Get student data
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header('Location: student_list.php');
    exit;
}

// Get student's class enrollments (using grades as proxy for enrolled classes)
$enrollments = $conn->query("
    SELECT DISTINCT c.class_name, c.subject, MIN(g.date_recorded) as enrollment_date, u.name as teacher_name
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    LEFT JOIN users u ON c.teacher_id = u.id
    WHERE g.student_id = {$student['id']}
    GROUP BY c.id, c.class_name, c.subject, u.name
    ORDER BY enrollment_date DESC
");

// Get student's grades
$grades = $conn->query("
    SELECT g.grade, g.term, g.date_recorded, c.class_name, c.subject
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    WHERE g.student_id = {$student['id']}
    ORDER BY g.date_recorded DESC
");

// Get attendance summary
$attendance_summary = $conn->query("
    SELECT
        COUNT(*) as total_sessions,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count
    FROM attendance
    WHERE student_id = {$student['id']}
")->fetch_assoc();

// Get recent attendance
$recent_attendance = $conn->query("
    SELECT a.date, a.status, c.class_name
    FROM attendance a
    JOIN classes c ON a.class_id = c.id
    WHERE a.student_id = {$student['id']}
    ORDER BY a.date DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; margin-bottom: 20px; }
        .profile-header { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; border-radius: 15px 15px 0 0; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .stat-card { background: white; border-radius: 10px; padding: 15px; text-align: center; }
        .stat-number { font-size: 1.8rem; font-weight: 600; color: #00bcd4; }
        .table th { background-color: #00bcd4; color: white; border: none; }
        .status-present { color: #28a745; }
        .status-absent { color: #dc3545; }
        .status-late { color: #ffc107; }
    </style>
</head>
<body>
    <?php include 'sidebar_registrar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user me-2 text-teal"></i>Student Profile</h2>
            <div>
                <a href="edit_student.php?id=<?php echo $student_id; ?>" class="btn btn-teal me-2">
                    <i class="fas fa-edit me-2"></i>Edit Student
                </a>
                <a href="student_list.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
            </div>
        </div>

        <!-- Profile Header -->
        <div class="card profile-header">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-2 text-center">
                        <i class="fas fa-user-circle fa-5x mb-3"></i>
                    </div>
                    <div class="col-md-10">
                        <h3 class="mb-2"><?php echo htmlspecialchars($student['name']); ?></h3>
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Student ID:</strong><br>
                                <?php echo htmlspecialchars($student['student_id']); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Status:</strong><br>
                                <span class="badge bg-<?php echo $student['status'] === 'active' ? 'success' : ($student['status'] === 'inactive' ? 'danger' : 'info'); ?> fs-6">
                                    <?php echo ucfirst($student['status']); ?>
                                </span>
                            </div>
                            <div class="col-md-3">
                                <strong>Enrolled:</strong><br>
                                <?php echo date('F d, Y', strtotime($student['enrollment_date'])); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Age:</strong><br>
                                <?php
                                if ($student['date_of_birth']) {
                                    $birth_date = new DateTime($student['date_of_birth']);
                                    $today = new DateTime();
                                    $age = $today->diff($birth_date)->y;
                                    echo $age . ' years old';
                                } else {
                                    echo 'Not specified';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-address-card me-2"></i>Contact Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Email:</strong><br>
                            <?php echo htmlspecialchars($student['email'] ?: 'Not provided'); ?>
                        </div>
                        <div class="mb-3">
                            <strong>Phone:</strong><br>
                            <?php echo htmlspecialchars($student['phone'] ?: 'Not provided'); ?>
                        </div>
                        <div class="mb-3">
                            <strong>Address:</strong><br>
                            <?php echo htmlspecialchars($student['address'] ?: 'Not provided'); ?>
                        </div>
                        <div class="mb-0">
                            <strong>Date of Birth:</strong><br>
                            <?php echo $student['date_of_birth'] ? date('F d, Y', strtotime($student['date_of_birth'])) : 'Not provided'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Summary -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Attendance Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="stat-card">
                                    <div class="stat-number text-success"><?php echo $attendance_summary['present_count'] ?? 0; ?></div>
                                    <small class="text-muted">Present</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat-card">
                                    <div class="stat-number text-danger"><?php echo $attendance_summary['absent_count'] ?? 0; ?></div>
                                    <small class="text-muted">Absent</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat-card">
                                    <div class="stat-number text-warning"><?php echo $attendance_summary['late_count'] ?? 0; ?></div>
                                    <small class="text-muted">Late</small>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 text-center">
                            <small class="text-muted">
                                Total Sessions: <?php echo $attendance_summary['total_sessions'] ?? 0; ?>
                                <?php if (($attendance_summary['total_sessions'] ?? 0) > 0): ?>
                                    (<?php echo round((($attendance_summary['present_count'] ?? 0) / $attendance_summary['total_sessions']) * 100, 1); ?>% attendance rate)
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Class Enrollments -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Class Enrollments</h5>
            </div>
            <div class="card-body">
                <?php if ($enrollments && $enrollments->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Class Name</th>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th>Enrollment Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($enrollment = $enrollments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($enrollment['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($enrollment['subject']); ?></td>
                                        <td><?php echo htmlspecialchars($enrollment['teacher_name'] ?: 'Not Assigned'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($enrollment['enrollment_date'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Class Enrollments</h5>
                        <p class="text-muted">This student is not enrolled in any classes yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grades -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Academic Performance</h5>
            </div>
            <div class="card-body">
                <?php if ($grades && $grades->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Grade</th>
                                    <th>Term</th>
                                    <th>Date Recorded</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($grade = $grades->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($grade['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($grade['subject']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $grade['grade'] >= 90 ? 'success' : ($grade['grade'] >= 80 ? 'primary' : ($grade['grade'] >= 70 ? 'warning' : 'danger')); ?>">
                                                <?php echo htmlspecialchars($grade['grade']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($grade['term']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($grade['date_recorded'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Grades Recorded</h5>
                        <p class="text-muted">No academic performance data available for this student yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Attendance -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Recent Attendance</h5>
            </div>
            <div class="card-body">
                <?php if ($recent_attendance && $recent_attendance->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($attendance = $recent_attendance->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($attendance['date'])); ?></td>
                                        <td><?php echo htmlspecialchars($attendance['class_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $attendance['status'] === 'present' ? 'success' : ($attendance['status'] === 'absent' ? 'danger' : 'warning'); ?>">
                                                <i class="fas fa-<?php echo $attendance['status'] === 'present' ? 'check' : ($attendance['status'] === 'absent' ? 'times' : 'clock'); ?> me-1"></i>
                                                <?php echo ucfirst($attendance['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Attendance Records</h5>
                        <p class="text-muted">No attendance data available for this student yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
