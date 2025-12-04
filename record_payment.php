<?php
require_once 'config.php';
requireRole('cashier');

$message = '';
$error = '';

if (isset($_GET['success'])) {
    $message = $_GET['success'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['record_payment'])) {
        $student_id = $_POST['student_id'];
        $amount = $_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $description = trim($_POST['description']);
        $reference = trim($_POST['reference']);

        if (!empty($student_id) && !empty($amount) && $amount > 0 && !empty($payment_method)) {
            $stmt = $conn->prepare("INSERT INTO payments (student_id, amount, payment_method, description, reference, recorded_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("idsssi", $student_id, $amount, $payment_method, $description, $reference, $_SESSION['user_id']);

            if ($stmt->execute()) {
                // Redirect to clear form and show success message
                header('Location: record_payment.php?success=' . urlencode("Payment of $" . number_format($amount, 2) . " recorded successfully!"));
                exit();
            } else {
                $error = "Error recording payment: " . $conn->error;
            }
        } else {
            $error = "Please fill in all required fields with valid data.";
        }
    }
}

// Get recent payments for this cashier
$recent_payments = $conn->prepare("
    SELECT p.*, s.name as student_name, s.student_id as student_number
    FROM payments p
    JOIN students s ON p.student_id = s.id
    WHERE p.recorded_by = ?
    ORDER BY p.payment_date DESC
    LIMIT 10
");
$recent_payments->bind_param("i", $_SESSION['user_id']);
$recent_payments->execute();
$recent_payments_result = $recent_payments->get_result();

// Get students for dropdown
$students = $conn->query("SELECT id, name, student_id FROM students WHERE status = 'active' ORDER BY name");

// Get cashier statistics
$total_recorded = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE recorded_by = ?");
$total_recorded->bind_param("i", $_SESSION['user_id']);
$total_recorded->execute();
$total_amount = $total_recorded->get_result()->fetch_assoc()['total'] ?? 0;

$today_recorded = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE recorded_by = ? AND DATE(payment_date) = CURDATE()");
$today_recorded->bind_param("i", $_SESSION['user_id']);
$today_recorded->execute();
$today_amount = $today_recorded->get_result()->fetch_assoc()['total'] ?? 0;

$payment_count = $conn->prepare("SELECT COUNT(*) as count FROM payments WHERE recorded_by = ?");
$payment_count->bind_param("i", $_SESSION['user_id']);
$payment_count->execute();
$total_count = $payment_count->get_result()->fetch_assoc()['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment - SchoolFlow Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .main-content { margin-left: 250px; padding: 20px; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        .btn-teal { background-color: #00bcd4; border-color: #00bcd4; color: white; }
        .btn-teal:hover { background-color: #0097a7; border-color: #0097a7; }
        .form-control:focus { border-color: #00bcd4; box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.25); }
        .stats-card { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; }
        .table th { background-color: #00bcd4; color: white; border: none; }
        .payment-card { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; }
    </style>
</head>
<body>
    <?php include 'sidebar_cashier.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-cash-register me-2 text-teal"></i>Record Payment</h2>
            <div>
                <a href="transactions.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-list me-2"></i>View Transactions
                </a>
                <a href="collections.php" class="btn btn-outline-primary">
                    <i class="fas fa-chart-bar me-2"></i>Collections
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($total_amount, 2); ?></h4>
                        <p class="mb-0">Total Recorded</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card payment-card">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-day fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($today_amount, 2); ?></h4>
                        <p class="mb-0">Today</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-receipt fa-2x mb-2"></i>
                        <h4><?php echo $total_count; ?></h4>
                        <p class="mb-0">Transactions</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Payment Form -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-teal text-white">
                        <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Record New Payment</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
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

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="amount" class="form-label">Amount ($) *</label>
                                    <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0.01" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="payment_method" class="form-label">Payment Method *</label>
                                    <select class="form-control" id="payment_method" name="payment_method" required>
                                        <option value="">Select Method</option>
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="check">Check</option>
                                        <option value="online">Online Payment</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <input type="text" class="form-control" id="description" name="description"
                                       placeholder="e.g., Tuition fee, Book payment, etc.">
                            </div>

                            <div class="mb-3">
                                <label for="reference" class="form-label">Reference Number</label>
                                <input type="text" class="form-control" id="reference" name="reference"
                                       placeholder="Check number, transaction ID, etc.">
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="record_payment" class="btn btn-teal">
                                    <i class="fas fa-save me-2"></i>Record Payment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Recent Payments -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Payments</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_payments_result && $recent_payments_result->num_rows > 0): ?>
                                        <?php while ($payment = $recent_payments_result->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($payment['student_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($payment['student_number']); ?></small>
                                                </td>
                                                <td><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></span>
                                                </td>
                                                <td><?php echo date('M d', strtotime($payment['payment_date'])); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No payments recorded yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
