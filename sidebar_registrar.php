<?php
require_once 'config.php';
requireRole('registrar');
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar bg-white shadow-sm" style="width: 250px; min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000;">
    <div class="p-3 border-bottom">
        <h5 class="text-teal mb-0">SchoolFlow Mini</h5>
        <small class="text-muted">Registrar Panel</small>
    </div>
    <nav class="nav flex-column py-3">
        <a class="nav-link <?php echo $current_page === 'registrar_dashboard.php' ? 'active bg-teal text-white' : 'text-dark'; ?>" href="registrar_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </a>
        <a class="nav-link <?php echo in_array($current_page, ['student_list.php', 'student_profile.php', 'edit_student.php']) ? 'active bg-teal text-white' : 'text-dark'; ?>" href="student_list.php">
            <i class="fas fa-users me-2"></i>Student List
        </a>
        <a class="nav-link <?php echo $current_page === 'add_student.php' ? 'active bg-teal text-white' : 'text-dark'; ?>" href="add_student.php">
            <i class="fas fa-user-plus me-2"></i>Add Student
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'enrollment') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="enrollment_status.php">
            <i class="fas fa-clipboard-list me-2"></i>Enrollment Status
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
