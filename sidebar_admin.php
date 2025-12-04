<?php
require_once 'config.php';
requireRole('admin');
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar bg-white shadow-sm" style="width: 250px; min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000;">
    <div class="p-3 border-bottom">
        <h5 class="text-teal mb-0">SchoolFlow Mini</h5>
        <small class="text-muted">Admin Panel</small>
    </div>
    <nav class="nav flex-column py-3">
        <a class="nav-link <?php echo $current_page === 'admin_dashboard.php' ? 'active bg-teal text-white' : 'text-dark'; ?>" href="admin_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'student') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="student_management.php">
            <i class="fas fa-users me-2"></i>Student Management
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'teacher') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="teacher_module.php">
            <i class="fas fa-chalkboard-teacher me-2"></i>Teacher Module
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'cashier') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="cashier_module.php">
            <i class="fas fa-cash-register me-2"></i>Cashier Module
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'class') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="class_management.php">
            <i class="fas fa-chalkboard me-2"></i>Class Management
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'user') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="user_accounts.php">
            <i class="fas fa-user-cog me-2"></i>User Accounts
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'report') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="system_reports.php">
            <i class="fas fa-chart-bar me-2"></i>System Reports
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
