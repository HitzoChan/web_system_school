<?php
require_once 'config.php';
requireRole('teacher');

if (!isset($_GET['class_id'])) {
    echo '<p class="text-danger">No class ID provided.</p>';
    exit();
}

$class_id = $_GET['class_id'];
$user_id = $_SESSION['user_id'];

// Verify the teacher owns this class
$class_check = $conn->prepare("SELECT id, class_name FROM classes WHERE id = ? AND teacher_id = ?");
$class_check->bind_param("ii", $class_id, $user_id);
$class_check->execute();

if ($class_check->get_result()->num_rows === 0) {
    echo '<p class="text-danger">Access denied or class not found.</p>';
    exit();
}

// Get students enrolled in this class (through grades or attendance)
$students = $conn->prepare("
    SELECT DISTINCT s.id, s.student_id, s.name, s.email, s.phone
    FROM students s
    INNER JOIN (
        SELECT student_id FROM grades WHERE class_id = ?
        UNION
        SELECT student_id FROM attendance WHERE class_id = ?
    ) enrollment ON s.id = enrollment.student_id
    ORDER BY s.name
");
$students->bind_param("ii", $class_id, $class_id);
$students->execute();
$result = $students->get_result();
?>

<?php if ($result->num_rows > 0): ?>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($student = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                        <td><?php echo htmlspecialchars($student['email'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($student['phone'] ?: 'N/A'); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i>
            Showing students who have grades or attendance records for this class.
        </small>
    </div>
<?php else: ?>
    <div class="text-center py-4">
        <i class="fas fa-users fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">No Students Found</h5>
        <p class="text-muted">No students have been enrolled in this class yet, or no grades/attendance have been recorded.</p>
    </div>
<?php endif; ?>
