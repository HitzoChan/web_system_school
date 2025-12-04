<?php
require_once 'config.php';
requireRole('registrar');

// Get enrollment statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'] ?? 0;
$new_this_month = $conn->query("SELECT COUNT(*) as count FROM students WHERE MONTH(enrollment_date) = MONTH(CURDATE()) AND YEAR(enrollment_date) = YEAR(CURDATE()) AND status = 'active'")->fetch_assoc()['count'] ?? 0;
$new_this_year = $conn->query("SELECT COUNT(*) as count FROM students WHERE YEAR(enrollment_date) = YEAR(CURDATE()) AND status = 'active'")->fetch_assoc()['count'] ?? 0;

// Get recent enrollments
$recent_enrollments = $conn->query("
    SELECT s.*
    FROM students s
    WHERE s.status = 'active'
    ORDER BY s.enrollment_date DESC
    LIMIT 10
");

// Get enrollment by month (last 12 months)
$monthly_enrollment = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    $count = $conn->query("SELECT COUNT(*) as count FROM students WHERE DATE_FORMAT(enrollment_date, '%Y-%m') = '$month' AND status = 'active'")->fetch_assoc()['count'] ?? 0;
    $monthly_enrollment[] = ['month' => $month_name, 'count' => $count];
}

// Get enrollment by status
$active_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'] ?? 0;
$inactive_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'inactive'")->fetch_assoc()['count'] ?? 0;
$graduated_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'graduated'")->fetch_assoc()['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollment Status - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; margin-bottom: 20px; }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
        .stats-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .stats-card.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
        .stats-card.info { background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%); }
        .table th { background-color: #00bcd4; color: white; border: none; }
        .status-active { background-color: #d4edda; color: #155724; }
        .status-inactive { background-color: #f8d7da; color: #721c24; }
        .status-graduated { background-color: #d1ecf1; color: #0c5460; }
        .trend-chart { height: 200px; background: #f8f9fa; border-radius: 10px; display: flex; align-items: end; justify-content: space-around; padding: 20px; }
        .trend-bar { background: #00bcd4; border-radius: 5px 5px 0 0; min-height: 10px; display: flex; flex-direction: column; align-items: center; justify-content: end; color: white; font-size: 0.8em; padding: 5px; }
    </style>
</head>
<body>
    <?php include 'sidebar_registrar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-clipboard-list me-2 text-teal"></i>Enrollment Status</h2>
            <div>
                <a href="student_list.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-users me-2"></i>Student List
                </a>
                <a href="add_student.php" class="btn btn-teal">
                    <i class="fas fa-user-plus me-2"></i>Add Student
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x mb-2"></i>
                        <h4><?php echo $total_students; ?></h4>
                        <p class="mb-0">Total Students</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card success">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-plus fa-2x mb-2"></i>
                        <h4><?php echo $new_this_month; ?></h4>
                        <p class="mb-0">This Month</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card warning">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                        <h4><?php echo $new_this_year; ?></h4>
                        <p class="mb-0">This Year</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card info">
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line fa-2x mb-2"></i>
                        <h4><?php echo $active_students; ?></h4>
                        <p class="mb-0">Active</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Enrollment Trend -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Enrollment Trend (Last 12 Months)</h5>
                    </div>
                    <div class="card-body">
                        <div class="trend-chart">
                            <?php
                            $max_count = max(array_column($monthly_enrollment, 'count')) ?: 1;
                            foreach ($monthly_enrollment as $data) {
                                $height = ($data['count'] / $max_count) * 150;
                                echo "<div class='trend-bar' style='height: {$height}px;'><span>{$data['count']}</span><small>{$data['month']}</small></div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Enrollments -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Enrollments</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Enrollment Date</th>
                                        <th>Status</th>
                                        <th>Enrolled By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_enrollments && $recent_enrollments->num_rows > 0): ?>
                                        <?php while ($student = $recent_enrollments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($student['enrollment_date'])); ?></td>
                                                <td>
                                                    <span class="badge status-<?php echo $student['status']; ?>">
                                                        <?php echo ucfirst($student['status']); ?>
                                                    </span>
                                                </td>
                                                <td>System</td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No enrollments found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enrollment Summary -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Enrollment Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>Active Students</span>
                                <span class="badge bg-success"><?php echo $active_students; ?></span>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar bg-success" style="width: <?php echo $total_students > 0 ? ($active_students / $total_students) * 100 : 0; ?>%"></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>Inactive Students</span>
                                <span class="badge bg-danger"><?php echo $inactive_students; ?></span>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar bg-danger" style="width: <?php echo $total_students > 0 ? ($inactive_students / $total_students) * 100 : 0; ?>%"></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>Graduated Students</span>
                                <span class="badge bg-info"><?php echo $graduated_students; ?></span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-info" style="width: <?php echo $total_students > 0 ? ($graduated_students / $total_students) * 100 : 0; ?>%"></div>
                            </div>
                        </div>

                        <hr>

                        <div class="text-center">
                            <h5 class="text-teal"><?php echo $total_students; ?></h5>
                            <small class="text-muted">Total Enrolled</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
