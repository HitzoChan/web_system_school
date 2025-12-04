<?php
require_once 'config.php';

if (isset($_GET['logout'])) {
    session_destroy();
    session_start();
    header('Location: login.php');
    exit();
}

if (isLoggedIn()) {
    switch ($_SESSION['role']) {
        case 'admin': header('Location: admin_dashboard.php'); break;
        case 'registrar': header('Location: registrar_dashboard.php'); break;
        case 'teacher': header('Location: teacher_dashboard.php'); break;
        case 'cashier': header('Location: cashier_dashboard.php'); break;
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $selectedRole = $_POST['role'];

    if (!empty($username) && !empty($password) && !empty($selectedRole)) {

        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ? AND role = ?");
        $stmt->bind_param("ss", $username, $selectedRole);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];

                switch ($user['role']) {
                    case 'admin': header('Location: admin_dashboard.php'); break;
                    case 'registrar': header('Location: registrar_dashboard.php'); break;
                    case 'teacher': header('Location: teacher_dashboard.php'); break;
                    case 'cashier': header('Location: cashier_dashboard.php'); break;
                }
                exit();
            }
        }
        $error = 'Invalid username, password, or role';
    } else {
        $error = 'Please fill in all fields';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SchoolFlow Login</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        --mint: #A8DADC;
        --navy: #2A4D69;
        --white: #FFF;
        --gray-border: #E2E6EA;
        --gray-text: #6C757D;
        --shadow-soft: rgba(0,0,0,0.06);
    }

    body {
        font-family: 'Inter', sans-serif;
        background: var(--white);
        margin: 0;
        height: 100vh;
        overflow: hidden;
    }

    .login-container {
        display: flex;
        height: 100vh;
    }

    /* LEFT PANEL */
    .illustration-side {
        flex: 1;
        background: linear-gradient(135deg, var(--mint), var(--navy));
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 2rem;
    }

    .illustration-side i {
        font-size: 5rem;
        margin-bottom: 1rem;
    }

    .illustration-side h2 {
        font-size: 2.4rem;
        font-weight: 600;
    }

    /* RIGHT PANEL */
    .login-side {
        flex: 1;
        padding: 3rem 4rem;
        background: #F8F9FA;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    h2 {
        font-size: 1.9rem;
        font-weight: 600;
        color: var(--navy);
        margin-bottom: 1.8rem;
    }

    .form-group {
        margin-bottom: 1.1rem;
    }

    .form-label {
        font-weight: 500;
        margin-bottom: 0.4rem;
        display: block;
        font-size: 0.95rem;
    }

    .form-control {
        padding: 0.7rem 1rem;
        font-size: 0.95rem;
        border-radius: 10px;
        border: 2px solid var(--gray-border);
        box-shadow: 0 1px 4px var(--shadow-soft);
    }

    /* ROLE CARDS */
    .role-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.8rem;
        margin-top: 0.5rem;
    }

    .role-card {
        padding: 1rem;
        border-radius: 12px;
        background: white;
        border: 2px solid var(--gray-border);
        text-align: center;
        cursor: pointer;
        transition: 0.25s ease;
    }

    .role-card:hover {
        border-color: var(--mint);
        transform: translateY(-2px);
    }

    .role-card:has(input:checked) {
        border-color: var(--mint);
        background: #f2fafb;
        box-shadow: 0 3px 12px rgba(168, 218, 220, 0.4);
    }

    .role-card i {
        font-size: 1.8rem;
        color: var(--navy);
    }

    .role-card span {
        font-weight: 600;
        display: block;
        margin-top: 0.4rem;
        font-size: 0.95rem;
    }

    .role-card input {
        display: none;
    }

    /* LOGIN BUTTON */
    .btn-login {
        padding: 0.7rem;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--mint), var(--navy));
        border: none;
        color: white;
        font-weight: 600;
        font-size: 0.95rem;
        width: 40%;
        margin: 1.5rem auto 0 auto;
        transition: 0.25s;
        display: block;
        text-align: center;
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(168,218,220,0.3);
    }

    /* ALERT */
    .alert {
        padding: 0.8rem;
        border-radius: 10px;
        margin-bottom: 1rem;
        font-size: 0.9rem;
        background: rgba(220, 53, 69, 0.12);
        color: #dc3545;
        border-left: 4px solid #dc3545;
    }
</style>
</head>

<body>
<div class="login-container">

    <div class="illustration-side">
        <i class="fas fa-graduation-cap"></i>
        <h2>Welcome Back</h2>
        <p>Access your personalized dashboard</p>
    </div>

    <div class="login-side">

        <h2>Sign In to Continue</h2>

        <?php if ($error): ?>
            <div class="alert"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <label class="form-label mt-2">Select Role</label>
            <div class="role-container">

                <label class="role-card">
                    <input type="radio" name="role" value="admin" required>
                    <i class="fas fa-user-shield"></i>
                    <span>Admin</span>
                </label>

                <label class="role-card">
                    <input type="radio" name="role" value="registrar" required>
                    <i class="fas fa-folder-open"></i>
                    <span>Registrar</span>
                </label>

                <label class="role-card">
                    <input type="radio" name="role" value="teacher" required>
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Teacher</span>
                </label>

                <label class="role-card">
                    <input type="radio" name="role" value="cashier" required>
                    <i class="fas fa-cash-register"></i>
                    <span>Cashier</span>
                </label>

            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt me-2"></i> Login
            </button>

        </form>

    </div>
</div>
</body>
</html>
