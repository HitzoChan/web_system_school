<?php
require_once 'config.php';
requireRole('cashier');

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month
$payment_method = $_GET['payment_method'] ?? '';
$student_filter = $_GET['student_id'] ?? '';

// Build query with filters
$query = "
    SELECT p.*, s.name as student_name, s.student_id as student_number, u.name as recorded_by_name
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN users u ON p.recorded_by = u.id
    WHERE p.recorded_by = ?
    AND DATE(p.payment_date) BETWEEN ? AND ?
";

$params = [$_SESSION['user_id'], $start_date, $end_date];
$types = "iss";

if (!empty($payment_method)) {
    $query .= " AND p.payment_method = ?";
    $params[] = $payment_method;
    $types .= "s";
}

$query .= " ORDER BY p.payment_date DESC, p.id DESC";

// Execute query
$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$payments = $stmt->get_result();

// Calculate totals
$total_amount = 0;
$payment_methods = [];
$payments->data_seek(0);
while ($payment = $payments->fetch_assoc()) {
    $total_amount += $payment['amount'];
    $method = $payment['payment_method'];
    if (!isset($payment_methods[$method])) {
        $payment_methods[$method] = 0;
    }
    $payment_methods[$method] += $payment['amount'];
}
$payments->data_seek(0);

// Get students for filter dropdown
$students = $conn->query("SELECT id, name, student_id FROM students WHERE status = 'active' ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - SchoolFlow Mini</title>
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
        .table td { vertical-align: middle; }
        .badge-cash { background-color: #28a745; }
        .badge-card { background-color: #007bff; }
        .badge-bank_transfer { background-color: #6f42c1; }
        .badge-check { background-color: #fd7e14; }
        .badge-online { background-color: #20c997; }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
        .filter-card { background-color: #f8f9fa; border: 1px solid #dee2e6; }
    </style>
</head>
<body>
    <?php include 'sidebar_cashier.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-list me-2 text-teal"></i>Transactions</h2>
            <div>
                <a href="record_payment.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-plus me-2"></i>Record Payment
                </a>
                <a href="collections.php" class="btn btn-teal">
                    <i class="fas fa-chart-bar me-2"></i>Collections
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($total_amount, 2); ?></h4>
                        <p class="mb-0">Total Amount</p>
                        <small><?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-receipt fa-2x mb-2"></i>
                        <h4><?php echo $payments->num_rows; ?></h4>
                        <p class="mb-0">Transactions</p>
                        <small>In selected period</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-calculator fa-2x mb-2"></i>
                        <h4>$<?php echo $payments->num_rows > 0 ? number_format($total_amount / $payments->num_rows, 2) : '0.00'; ?></h4>
                        <p class="mb-0">Average</p>
                        <small>Per transaction</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card filter-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select class="form-control" id="payment_method" name="payment_method">
                            <option value="">All Methods</option>
                            <option value="cash" <?php echo $payment_method === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="card" <?php echo $payment_method === 'card' ? 'selected' : ''; ?>>Card</option>
                            <option value="bank_transfer" <?php echo $payment_method === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="check" <?php echo $payment_method === 'check' ? 'selected' : ''; ?>>Check</option>
                            <option value="online" <?php echo $payment_method === 'online' ? 'selected' : ''; ?>>Online</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="student_id" class="form-label">Student</label>
                        <select class="form-control" id="student_id" name="student_id">
                            <option value="">All Students</option>
                            <?php
                            $students->data_seek(0);
                            while ($student = $students->fetch_assoc()):
                            ?>
                                <option value="<?php echo $student['id']; ?>" <?php echo $student_filter == $student['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['student_id']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-teal me-2">
                            <i class="fas fa-filter me-2"></i>Apply Filters
                        </button>
                        <a href="transactions.php" class="btn btn-outline-secondary">
                            <i class="fas fa-undo me-2"></i>Clear Filters
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Payment Methods Summary -->
        <?php if (!empty($payment_methods)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Payment Methods Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($payment_methods as $method => $amount): ?>
                        <div class="col-md-2 col-sm-4 mb-3">
                            <div class="text-center">
                                <span class="badge badge-<?php echo $method; ?> fs-6 mb-2">
                                    <?php echo ucfirst(str_replace('_', ' ', $method)); ?>
                                </span>
                                <br>
                                <strong>$<?php echo number_format($amount, 2); ?></strong>
                                <br>
                                <small class="text-muted"><?php echo round(($amount / $total_amount) * 100, 1); ?>%</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Transactions Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Transaction History</h5>
                <span class="badge bg-info"><?php echo $payments->num_rows; ?> transactions</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Description</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($payments->num_rows > 0): ?>
                                <?php while ($payment = $payments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($payment['student_name']); ?></strong><br>
                                            <small class="text-muted">ID: <?php echo htmlspecialchars($payment['student_number']); ?></small>
                                        </td>
                                        <td><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge badge-<?php echo $payment['payment_method']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($payment['description'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($payment['reference'] ?: 'N/A'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                    No transactions found for the selected period.
                                </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
