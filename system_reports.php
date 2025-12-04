<?php
require_once 'config.php';
requireRole('admin');

// Get comprehensive statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'] ?? 0;
$total_teachers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")->fetch_assoc()['count'] ?? 0;
$total_payments = $conn->query("SELECT SUM(amount) as total FROM payments")->fetch_assoc()['total'] ?? 0;
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0;

// Monthly trends (last 6 months)
$monthly_students = [];
$monthly_revenue = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));

    $student_count = $conn->query("SELECT COUNT(*) as count FROM students WHERE DATE_FORMAT(enrollment_date, '%Y-%m') = '$month'")->fetch_assoc()['count'] ?? 0;
    $revenue = $conn->query("SELECT SUM(amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '$month'")->fetch_assoc()['total'] ?? 0;

    $monthly_students[] = ['month' => $month_name, 'count' => $student_count];
    $monthly_revenue[] = ['month' => $month_name, 'amount' => $revenue];
}

// Top performing students (by average grade)
$top_students = $conn->query("
    SELECT s.name, s.student_id, AVG(g.grade) as avg_grade, COUNT(g.id) as total_grades
    FROM students s
    LEFT JOIN grades g ON s.id = g.student_id
    GROUP BY s.id, s.name, s.student_id
    HAVING total_grades > 0
    ORDER BY avg_grade DESC
    LIMIT 5
");

// Top paying students
$top_payers = $conn->query("
    SELECT s.name, s.student_id, SUM(p.amount) as total_paid, COUNT(p.id) as payment_count
    FROM students s
    JOIN payments p ON s.id = p.student_id
    GROUP BY s.id, s.name, s.student_id
    ORDER BY total_paid DESC
    LIMIT 5
");

// Recent activities (last 10)
$recent_activities = $conn->query("
    (SELECT 'User Created' as activity, u.name as details, u.created_at as date FROM users u ORDER BY u.created_at DESC LIMIT 3)
    UNION ALL
    (SELECT 'Student Enrolled' as activity, CONCAT(s.name, ' (', s.student_id, ')') as details, s.enrollment_date as date FROM students s ORDER BY s.enrollment_date DESC LIMIT 3)
    UNION ALL
    (SELECT 'Payment Recorded' as activity, CONCAT('Amount: $', p.amount, ' for ', s.name) as details, p.payment_date as date FROM payments p JOIN students s ON p.student_id = s.id ORDER BY p.payment_date DESC LIMIT 4)
    ORDER BY date DESC
    LIMIT 10
");

// Attendance rate
$total_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE status = 'present'")->fetch_assoc()['count'] ?? 0;
$total_records = $conn->query("SELECT COUNT(*) as count FROM attendance")->fetch_assoc()['count'] ?? 0;
$attendance_rate = $total_records > 0 ? round(($total_attendance / $total_records) * 100, 1) : 0;

// Average grade
$avg_grade = $conn->query("SELECT AVG(grade) as avg FROM grades WHERE grade IS NOT NULL AND grade != ''")->fetch_assoc()['avg'] ?? 0;
$avg_grade = $avg_grade > 0 ? round($avg_grade, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - SchoolFlow Mini</title>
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
        .activity-badge { font-size: 0.8em; padding: 0.25rem 0.5rem; }
        .trend-chart { height: 200px; background: #f8f9fa; border-radius: 10px; display: flex; align-items: end; justify-content: space-around; padding: 20px; }
        .trend-bar { background: #00bcd4; border-radius: 5px 5px 0 0; min-height: 10px; display: flex; flex-direction: column; align-items: center; justify-content: end; color: white; font-size: 0.8em; padding: 5px; }
        .print-btn { position: fixed; top: 20px; right: 20px; z-index: 1000; }
    </style>
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>

    <button class="btn btn-teal print-btn" onclick="window.print()">
        <i class="fas fa-print me-2"></i>Print Report
    </button>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-chart-bar me-2 text-teal"></i>System Reports</h2>
            <small class="text-muted">Generated on <?php echo date('F d, Y H:i'); ?></small>
        </div>

        <!-- Key Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x mb-2"></i>
                        <h3><?php echo $total_students; ?></h3>
                        <p class="mb-0">Active Students</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card success">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                        <h3>$<?php echo number_format($total_payments, 2); ?></h3>
                        <p class="mb-0">Total Revenue</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card warning">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-check fa-2x mb-2"></i>
                        <h3><?php echo $attendance_rate; ?>%</h3>
                        <p class="mb-0">Attendance Rate</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card info">
                    <div class="card-body text-center">
                        <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                        <h3><?php echo $avg_grade; ?></h3>
                        <p class="mb-0">Avg Grade</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Trends -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>New Students (Last 6 Months)</h5>
                    </div>
                    <div class="card-body">
                        <div class="trend-chart">
                            <?php
                            $max_students = max(array_column($monthly_students, 'count')) ?: 1;
                            foreach ($monthly_students as $data) {
                                $height = ($data['count'] / $max_students) * 150;
                                echo "<div class='trend-bar' style='height: {$height}px;'><span>{$data['count']}</span><small>{$data['month']}</small></div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Revenue (Last 6 Months)</h5>
                    </div>
                    <div class="card-body">
                        <div class="trend-chart">
                            <?php
                            $max_revenue = max(array_column($monthly_revenue, 'amount')) ?: 1;
                            foreach ($monthly_revenue as $data) {
                                $height = ($data['amount'] / $max_revenue) * 150;
                                echo "<div class='trend-bar' style='height: {$height}px;'><span>$" . number_format($data['amount'], 0) . "</span><small>{$data['month']}</small></div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Performers and Recent Activity -->
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Top Students</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($top_students && $top_students->num_rows > 0): ?>
                            <?php $rank = 1; while ($student = $top_students->fetch_assoc()): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <strong><?php echo $rank; ?>. <?php echo htmlspecialchars($student['name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                                    </div>
                                    <span class="badge bg-success"><?php echo number_format($student['avg_grade'], 1); ?></span>
                                </div>
                            <?php $rank++; endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No grade data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-dollar-sign me-2"></i>Top Payers</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($top_payers && $top_payers->num_rows > 0): ?>
                            <?php $rank = 1; while ($payer = $top_payers->fetch_assoc()): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <strong><?php echo $rank; ?>. <?php echo htmlspecialchars($payer['name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($payer['student_id']); ?></small>
                                    </div>
                                    <span class="badge bg-info">$<?php echo number_format($payer['total_paid'], 0); ?></span>
                                </div>
                            <?php $rank++; endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No payment data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <?php if ($recent_activities && $recent_activities->num_rows > 0): ?>
                            <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                                <div class="d-flex mb-2">
                                    <div class="flex-grow-1">
                                        <small class="text-muted"><?php echo date('M d, H:i', strtotime($activity['date'])); ?></small><br>
                                        <strong><?php echo htmlspecialchars($activity['activity']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($activity['details']); ?></small>
                                    </div>
                                </div>
                                <hr class="my-2">
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No recent activity</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Overview -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>System Overview</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3">
                        <h4 class="text-teal"><?php echo $total_users; ?></h4>
                        <p class="mb-0">Total Users</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-teal"><?php echo $total_teachers; ?></h4>
                        <p class="mb-0">Teachers</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-teal"><?php echo $total_students; ?></h4>
                        <p class="mb-0">Students</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-teal">$<?php echo number_format($total_payments, 2); ?></h4>
                        <p class="mb-0">Total Revenue</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
