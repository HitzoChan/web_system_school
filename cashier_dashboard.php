<?php
require_once 'config.php';
requireRole('cashier');

// Get payment statistics
$today_payments = $conn->query("SELECT SUM(amount) as total FROM payments WHERE DATE(payment_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$monthly_payments = $conn->query("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")->fetch_assoc()['total'] ?? 0;

// Get outstanding balances (simplified - assuming each student owes $1000)
$outstanding = $conn->query("SELECT COUNT(*) as count FROM students s LEFT JOIN (SELECT student_id, SUM(amount) as paid FROM payments GROUP BY student_id) p ON s.id = p.student_id WHERE COALESCE(p.paid, 0) < 1000 AND s.status = 'active'")->fetch_assoc()['count'];

// Get recent payments
$recent_payments = $conn->query("SELECT p.amount, p.payment_date, s.name as student_name FROM payments p JOIN students s ON p.student_id = s.id ORDER BY p.payment_date DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard - SchoolFlow Mini</title>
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
        .payment-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .btn-record {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            border: none;
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 500;
            color: white;
        }
        .btn-record:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00695c 100%);
            color: white;
        }
    </style>
</head>
<body>
    <?php include 'sidebar_cashier.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-dark">Cashier Dashboard</h1>
            <small class="text-muted">Welcome back, <?php echo getCurrentUser()['name']; ?></small>
        </div>

        <!-- Payments Overview -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success text-white me-3">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div>
                            <div class="stat-number">$<?php echo number_format($today_payments, 2); ?></div>
                            <div class="text-muted">Today's Collection</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary text-white me-3">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div>
                            <div class="stat-number">$<?php echo number_format($monthly_payments, 2); ?></div>
                            <div class="text-muted">Monthly Collection</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning text-white me-3">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $outstanding; ?></div>
                            <div class="text-muted">Outstanding Balances</div>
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
                        <a href="record_payment.php" class="btn btn-record">
                            <i class="fas fa-plus-circle me-2"></i>Record Payment
                        </a>
                        <a href="transactions.php" class="btn btn-outline-primary">
                            <i class="fas fa-list me-2"></i>View Transactions
                        </a>
                        <a href="collections.php" class="btn btn-outline-info">
                            <i class="fas fa-coins me-2"></i>Collections Report
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="row">
            <div class="col-12">
                <div class="payment-card">
                    <div class="p-3 border-bottom bg-light">
                        <h5 class="mb-0 text-dark"><i class="fas fa-receipt me-2"></i>Recent Payments</h5>
                    </div>
                    <div class="p-3">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($payment = $recent_payments->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $payment['student_name']; ?></td>
                                            <td class="text-success fw-bold">$<?php echo number_format($payment['amount'], 2); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="transactions.php" class="btn btn-outline-secondary">View All Transactions</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
