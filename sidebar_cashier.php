<?php
require_once 'config.php';
requireRole('cashier');
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar bg-white shadow-sm" style="width: 250px; min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000;">
    <div class="p-3 border-bottom">
        <h5 class="text-teal mb-0">SchoolFlow Mini</h5>
        <small class="text-muted">Cashier Panel</small>
    </div>
    <nav class="nav flex-column py-3">
        <a class="nav-link <?php echo $current_page === 'cashier_dashboard.php' ? 'active bg-teal text-white' : 'text-dark'; ?>" href="cashier_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'record_payment') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="record_payment.php">
            <i class="fas fa-plus-circle me-2"></i>Record Payment
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'transaction') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="transactions.php">
            <i class="fas fa-list me-2"></i>Transactions
        </a>
        <a class="nav-link <?php echo $current_page === 'collections.php' ? 'active bg-teal text-white' : 'text-dark'; ?>" href="collections.php">
            <i class="fas fa-coins me-2"></i>Collections
        </a>
    </nav>
    <div class="mt-auto p-3 border-top">
        <a class="nav-link text-danger" href="logout.php">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </a>
    </div>
</div>

<style>
    .bg-teal {
        background-color: #00bcd4 !important;
    }
    .text-teal {
        color: #00bcd4 !important;
    }
    .sidebar .nav-link {
        padding: 0.75rem 1rem;
        border-radius: 8px;
        margin: 0.25rem 0.5rem;
        transition: all 0.3s ease;
    }
    .sidebar .nav-link:hover {
        background-color: #f8f9fa;
    }
    .sidebar .nav-link.active {
        background-color: #00bcd4 !important;
        color: white !important;
    }
</style>
