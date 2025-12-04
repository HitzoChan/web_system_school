<?php
require_once 'config.php';
requireRole('admin');

// Get statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'];
$total_teachers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")->fetch_assoc()['count'];
$daily_collection = $conn->query("SELECT SUM(amount) as total FROM payments WHERE DATE(payment_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;

// Get recent activity (last 10 actions)
$recent_activity = $conn->query("
    (SELECT 'Student Added' as action, name as details, enrollment_date as date FROM students ORDER BY enrollment_date DESC LIMIT 5)
    UNION ALL
    (SELECT 'Payment Recorded' as action, CONCAT('Amount: $', amount) as details, payment_date as date FROM payments ORDER BY payment_date DESC LIMIT 5)
    ORDER BY date DESC LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SchoolFlow Mini</title>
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
        .activity-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .activity-item {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .bg-teal {
            background-color: #00bcd4 !important;
        }
        .text-teal {
            color: #00bcd4 !important;
        }
    </style>
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-dark">Admin Dashboard</h1>
            <small class="text-muted">Welcome back, <?php echo getCurrentUser()['name']; ?></small>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary text-white me-3">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $total_students; ?></div>
                            <div class="text-muted">Total Students</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success text-white me-3">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $total_teachers; ?></div>
                            <div class="text-muted">Total Teachers</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning text-white me-3">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div>
                            <div class="stat-number">$<?php echo number_format($daily_collection, 2); ?></div>
                            <div class="text-muted">Daily Collection</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Logs -->
        <div class="row">
            <div class="col-md-8">
                <div class="activity-card">
                    <div class="p-3 border-bottom bg-light">
                        <h5 class="mb-0 text-dark"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                    </div>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $activity['action']; ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $activity['details']; ?></small>
                                    </div>
                                    <small class="text-muted"><?php echo date('M d, H:i', strtotime($activity['date'])); ?></small>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="activity-card p-3">
                    <h5 class="mb-3 text-dark">Quick Actions</h5>
                    <div class="d-grid gap-2">
                        <a href="student_management.php" class="btn btn-outline-primary">
                            <i class="fas fa-users me-2"></i>Manage Students
                        </a>
                        <a href="user_accounts.php" class="btn btn-outline-success">
                            <i class="fas fa-user-cog me-2"></i>Manage Users
                        </a>
                        <a href="system_reports.php" class="btn btn-outline-info">
                            <i class="fas fa-chart-bar me-2"></i>View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
