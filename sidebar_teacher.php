<?php
require_once 'config.php';
requireRole('teacher');
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar bg-white shadow-sm" style="width: 250px; min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000;">
    <div class="p-3 border-bottom">
        <h5 class="text-teal mb-0">SchoolFlow Mini</h5>
        <small class="text-muted">Teacher Panel</small>
    </div>
    <nav class="nav flex-column py-3">
        <a class="nav-link <?php echo $current_page === 'teacher_dashboard.php' ? 'active bg-teal text-white' : 'text-dark'; ?>" href="teacher_dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'classes') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="my_classes.php">
            <i class="fas fa-book me-2"></i>My Classes
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'attendance') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="attendance.php">
            <i class="fas fa-calendar-check me-2"></i>Attendance
        </a>
        <a class="nav-link <?php echo strpos($current_page, 'grade') !== false ? 'active bg-teal text-white' : 'text-dark'; ?>" href="grades.php">
            <i class="fas fa-graduation-cap me-2"></i>Grades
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
