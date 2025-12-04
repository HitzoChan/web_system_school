<?php
require_once 'config.php';
requireRole('cashier');

// Get date range for collections report
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month

// Get collections data
$collections_query = "
    SELECT
        DATE(p.payment_date) as collection_date,
        SUM(p.amount) as daily_total,
        COUNT(p.id) as transaction_count,
        GROUP_CONCAT(DISTINCT p.payment_method ORDER BY p.payment_method) as methods_used
    FROM payments p
    WHERE p.recorded_by = ?
    AND DATE(p.payment_date) BETWEEN ? AND ?
    GROUP BY DATE(p.payment_date)
    ORDER BY collection_date DESC
";

$stmt = $conn->prepare($collections_query);
$stmt->bind_param("iss", $_SESSION['user_id'], $start_date, $end_date);
$stmt->execute();
$collections = $stmt->get_result();

// Calculate totals
$total_collected = 0;
$total_transactions = 0;
$collections->data_seek(0);
while ($collection = $collections->fetch_assoc()) {
    $total_collected += $collection['daily_total'];
    $total_transactions += $collection['transaction_count'];
}
$collections->data_seek(0);

// Get payment method breakdown
$method_breakdown_query = "
    SELECT
        payment_method,
        SUM(amount) as total_amount,
        COUNT(*) as transaction_count
    FROM payments
    WHERE recorded_by = ?
    AND DATE(payment_date) BETWEEN ? AND ?
    GROUP BY payment_method
    ORDER BY total_amount DESC
";

$stmt2 = $conn->prepare($method_breakdown_query);
$stmt2->bind_param("iss", $_SESSION['user_id'], $start_date, $end_date);
$stmt2->execute();
$method_breakdown = $stmt2->get_result();

// Get top paying students
$top_students_query = "
    SELECT
        s.name,
        s.student_id,
        SUM(p.amount) as total_paid,
        COUNT(p.id) as payment_count
    FROM payments p
    JOIN students s ON p.student_id = s.id
    WHERE p.recorded_by = ?
    AND DATE(p.payment_date) BETWEEN ? AND ?
    GROUP BY s.id, s.name, s.student_id
    ORDER BY total_paid DESC
    LIMIT 10
";

$stmt3 = $conn->prepare($top_students_query);
$stmt3->bind_param("iss", $_SESSION['user_id'], $start_date, $end_date);
$stmt3->execute();
$top_students = $stmt3->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collections Report - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .table th { background-color: #00bcd4; color: white; border: none; }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
        .summary-card { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; }
        .badge-cash { background-color: #28a745; }
        .badge-card { background-color: #007bff; }
        .badge-bank_transfer { background-color: #6f42c1; }
        .badge-check { background-color: #fd7e14; }
        .badge-online { background-color: #20c997; }
    </style>
</head>
<body>
    <?php include 'sidebar_cashier.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-coins me-2 text-teal"></i>Collections Report</h2>
            <div>
                <a href="record_payment.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-plus me-2"></i>Record Payment
                </a>
                <a href="transactions.php" class="btn btn-teal">
                    <i class="fas fa-list me-2"></i>Transactions
                </a>
            </div>
        </div>

        <!-- Date Range Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-teal w-100">
                            <i class="fas fa-filter me-2"></i>Update Report
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card summary-card">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($total_collected, 2); ?></h4>
                        <p class="mb-0">Total Collected</p>
                        <small><?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-receipt fa-2x mb-2"></i>
                        <h4><?php echo $total_transactions; ?></h4>
                        <p class="mb-0">Total Transactions</p>
                        <small>In selected period</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-calculator fa-2x mb-2"></i>
                        <h4>$<?php echo $total_transactions > 0 ? number_format($total_collected / $total_transactions, 2) : '0.00'; ?></h4>
                        <p class="mb-0">Average Transaction</p>
                        <small>Per payment</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Daily Collections -->
            <div class="col-md-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Daily Collections</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount Collected</th>
                                        <th>Transactions</th>
                                        <th>Payment Methods</th>
                                        <th>Average</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($collections->num_rows > 0): ?>
                                        <?php while ($collection = $collections->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($collection['collection_date'])); ?></td>
                                                <td><strong>$<?php echo number_format($collection['daily_total'], 2); ?></strong></td>
                                                <td><?php echo $collection['transaction_count']; ?></td>
                                                <td>
                                                    <?php
                                                    $methods = explode(',', $collection['methods_used']);
                                                    foreach ($methods as $method):
                                                        $method_class = 'badge-' . str_replace('_', '-', $method);
                                                    ?>
                                                        <span class="badge <?php echo $method_class; ?> me-1">
                                                            <?php echo ucfirst(str_replace('_', ' ', $method)); ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </td>
                                                <td>$<?php echo number_format($collection['daily_total'] / $collection['transaction_count'], 2); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                                No collections found for the selected period.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Methods & Top Students -->
            <div class="col-md-4">
                <!-- Payment Methods Breakdown -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Payment Methods</h6>
                    </div>
                    <div class="card-body">
                        <?php if ($method_breakdown->num_rows > 0): ?>
                            <?php while ($method = $method_breakdown->fetch_assoc()): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge badge-<?php echo str_replace('_', '-', $method['payment_method']); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $method['payment_method'])); ?>
                                    </span>
                                    <div class="text-end">
                                        <strong>$<?php echo number_format($method['total_amount'], 2); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $method['transaction_count']; ?> txns</small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <small>No payment methods used in this period.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Top Paying Students -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-trophy me-2"></i>Top Contributors</h6>
                    </div>
                    <div class="card-body">
                        <?php if ($top_students->num_rows > 0): ?>
                            <?php while ($student = $top_students->fetch_assoc()): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <strong>$<?php echo number_format($student['total_paid'], 2); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $student['payment_count']; ?> payments</small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <small>No student payments in this period.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
