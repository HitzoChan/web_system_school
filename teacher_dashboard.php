<?php
require_once 'config.php';
requireRole('teacher');

$user_id = $_SESSION['user_id'];

// Get teacher's classes with student count based on grades/attendance
$classes = $conn->query("
    SELECT c.*,
           COUNT(DISTINCT COALESCE(g.student_id, a.student_id)) as student_count
    FROM classes c
    LEFT JOIN grades g ON c.id = g.class_id
    LEFT JOIN attendance a ON c.id = a.class_id
    WHERE c.teacher_id = $user_id
    GROUP BY c.id
");

// Get attendance stats for today (for all classes taught by this teacher)
$today = date('Y-m-d');
$today_attendance = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present FROM attendance a JOIN classes c ON a.class_id = c.id WHERE c.teacher_id = $user_id AND a.date = '$today'")->fetch_assoc();

// Get grade stats with college GPA calculation (1.0-5.0 scale)
$grades_stats = $conn->query("
    SELECT COUNT(*) as total_grades,
           AVG(
               CASE
                   WHEN grade REGEXP '^[0-9]+\\.?[0-9]*$' THEN
                       CASE
                           WHEN CAST(grade AS DECIMAL) <= 1.25 THEN 4.0
                           WHEN CAST(grade AS DECIMAL) <= 1.75 THEN 3.5
                           WHEN CAST(grade AS DECIMAL) <= 2.25 THEN 3.0
                           WHEN CAST(grade AS DECIMAL) <= 2.75 THEN 2.5
                           WHEN CAST(grade AS DECIMAL) <= 3.0 THEN 2.0
                           WHEN CAST(grade AS DECIMAL) <= 5.0 THEN 1.0
                           ELSE 0.0
                       END
                   WHEN UPPER(grade) LIKE 'A%' THEN 4.0
                   WHEN UPPER(grade) LIKE 'B%' THEN 3.0
                   WHEN UPPER(grade) LIKE 'C%' THEN 2.0
                   WHEN UPPER(grade) LIKE 'D%' THEN 1.0
                   ELSE 0.0
               END
           ) as avg_gpa
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    WHERE c.teacher_id = $user_id
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: none;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 600;
            color: #333;
        }
        .class-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .class-card:hover {
            transform: translateY(-5px);
        }
        .btn-action {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            border: none;
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            color: white;
        }
        .btn-action:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00695c 100%);
            color: white;
        }
    </style>
</head>
<body>
    <?php include 'sidebar_teacher.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-dark">Teacher Dashboard</h1>
            <small class="text-muted">Welcome back, <?php echo getCurrentUser()['name']; ?></small>
        </div>

        <!-- Class Summary -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary text-white me-3">
                            <i class="fas fa-book"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $classes->num_rows; ?></div>
                            <div class="text-muted">My Classes</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success text-white me-3">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $today_attendance['present'] ?? 0; ?>/<?php echo $today_attendance['total'] ?? 0; ?></div>
                            <div class="text-muted">Today's Attendance</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning text-white me-3">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo number_format($grades_stats['avg_gpa'] ?? 0, 1); ?></div>
                            <div class="text-muted">Avg GPA</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="stat-card p-4">
                    <h5 class="mb-3 text-dark">Quick Actions</h5>
                    <div class="d-flex gap-3">
                        <a href="attendance.php" class="btn btn-action">
                            <i class="fas fa-calendar-check me-2"></i>Take Attendance
                        </a>
                        <a href="grades.php" class="btn btn-outline-primary">
                            <i class="fas fa-graduation-cap me-2"></i>Enter Grades
                        </a>
                        <a href="my_classes.php" class="btn btn-outline-info">
                            <i class="fas fa-book me-2"></i>View Classes
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Classes -->
        <div class="row">
            <div class="col-12">
                <div class="class-card">
                    <div class="p-3 border-bottom bg-light">
                        <h5 class="mb-0 text-dark"><i class="fas fa-chalkboard me-2"></i>My Classes</h5>
                    </div>
                    <div class="p-3">
                        <div class="row">
                            <?php while ($class = $classes->fetch_assoc()): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body">
                                            <h6 class="card-title text-primary"><?php echo $class['class_name']; ?></h6>
                                            <p class="card-text text-muted mb-2"><?php echo $class['subject']; ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted"><?php echo $class['student_count']; ?> students</small>
                                                <div>
                                                    <a href="attendance.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-success me-1">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="grades.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-graduation-cap"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
