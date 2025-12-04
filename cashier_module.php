<?php
require_once 'config.php';
requireRole('admin');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_payment'])) {
        $student_id = $_POST['student_id'];
        $amount = $_POST['amount'];
        $description = trim($_POST['description']);

        if (!empty($student_id) && !empty($amount) && $amount > 0) {
            $stmt = $conn->prepare("INSERT INTO payments (student_id, amount, description, recorded_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("idsi", $student_id, $amount, $description, $_SESSION['user_id']);

            if ($stmt->execute()) {
                $message = "Payment recorded successfully!";
            } else {
                $error = "Error recording payment: " . $conn->error;
            }
        } else {
            $error = "Please fill in all required fields with valid data.";
        }
    }
}

// Get all payments with student info
$payments_query = "
    SELECT p.*, s.name as student_name, s.student_id as student_number, u.name as recorded_by_name
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN users u ON p.recorded_by = u.id
    ORDER BY p.payment_date DESC
    LIMIT 50
";
$payments = $conn->query($payments_query);

// Get payment statistics
$total_payments = $conn->query("SELECT SUM(amount) as total FROM payments")->fetch_assoc()['total'] ?? 0;
$monthly_payments = $conn->query("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURRENT_DATE()) AND YEAR(payment_date) = YEAR(CURRENT_DATE())")->fetch_assoc()['total'] ?? 0;
$payment_count = $conn->query("SELECT COUNT(*) as count FROM payments")->fetch_assoc()['count'] ?? 0;

// Get students for payment form
$students = $conn->query("SELECT id, name, student_id FROM students ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Module - SchoolFlow Mini</title>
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
        .badge-success { background-color: #28a745; }
        .modal-content { border-radius: 15px; }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
    </style>
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-cash-register me-2 text-teal"></i>Cashier Module</h2>
            <button class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                <i class="fas fa-plus me-2"></i>Record Payment
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($total_payments, 2); ?></h4>
                        <p class="mb-0">Total Payments</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($monthly_payments, 2); ?></h4>
                        <p class="mb-0">This Month</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-receipt fa-2x mb-2"></i>
                        <h4><?php echo $payment_count; ?></h4>
                        <p class="mb-0">Total Transactions</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payments Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Recent Payments</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Recorded By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($payments && $payments->num_rows > 0): ?>
                                <?php while ($payment = $payments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($payment['student_name']); ?></strong><br>
                                            <small class="text-muted">ID: <?php echo htmlspecialchars($payment['student_number']); ?></small>
                                        </td>
                                        <td><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                        <td><?php echo htmlspecialchars($payment['description'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($payment['recorded_by_name']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No payments recorded yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Payment Modal -->
    <div class="modal fade" id="addPaymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record New Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="student_id" class="form-label">Student *</label>
                            <select class="form-control" id="student_id" name="student_id" required>
                                <option value="">Select Student</option>
                                <?php while ($student = $students->fetch_assoc()): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['student_id']); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="amount" class="form-label">Amount ($) *</label>
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="e.g., Tuition fee, Book payment, etc."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_payment" class="btn btn-teal">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
