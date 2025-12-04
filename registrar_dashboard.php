<?php
require_once 'config.php';
requireRole('registrar');

// Get enrollment statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'];
$new_enrollments = $conn->query("SELECT COUNT(*) as count FROM students WHERE MONTH(enrollment_date) = MONTH(CURDATE()) AND YEAR(enrollment_date) = YEAR(CURDATE())")->fetch_assoc()['count'];

// Get recent students
$recent_students = $conn->query("SELECT student_id, name, enrollment_date FROM students ORDER BY enrollment_date DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Dashboard - SchoolFlow Mini</title>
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
        .student-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .btn-add {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            border: none;
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 500;
            color: white;
        }
        .btn-add:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00695c 100%);
            color: white;
        }
    </style>
</head>
<body>
    <?php include 'sidebar_registrar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-dark">Registrar Dashboard</h1>
            <small class="text-muted">Welcome back, <?php echo getCurrentUser()['name']; ?></small>
        </div>

        <!-- Enrollment Summary -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary text-white me-3">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $total_students; ?></div>
                            <div class="text-muted">Total Enrolled Students</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success text-white me-3">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $new_enrollments; ?></div>
                            <div class="text-muted">New This Month</div>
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
                        <a href="add_student.php" class="btn btn-add">
                            <i class="fas fa-user-plus me-2"></i>Add Student
                        </a>
                        <a href="student_list.php" class="btn btn-outline-primary">
                            <i class="fas fa-list me-2"></i>View All Students
                        </a>
                        <a href="enrollment_status.php" class="btn btn-outline-info">
                            <i class="fas fa-clipboard-check me-2"></i>Enrollment Status
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Directory Preview -->
        <div class="row">
            <div class="col-12">
                <div class="student-card">
                    <div class="p-3 border-bottom bg-light">
                        <h5 class="mb-0 text-dark"><i class="fas fa-address-book me-2"></i>Recent Student Enrollments</h5>
                    </div>
                    <div class="p-3">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Enrollment Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $recent_students->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $student['student_id']; ?></td>
                                            <td><?php echo $student['name']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($student['enrollment_date'])); ?></td>
                                            <td>
                                                <a href="edit_student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="student_list.php" class="btn btn-outline-secondary">View All Students</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
