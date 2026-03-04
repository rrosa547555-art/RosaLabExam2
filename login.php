<?php
/*
 * login.php – User Authentication
 * Validates credentials with prepared statements and bcrypt verification.
 */

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

include 'db.php';
include 'csrf.php';

// Already authenticated? Go to dashboard
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}

$err_msg = "";

// ── Handle form submission ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $csrf_ok = validate_csrf_token($_POST['csrf_token'] ?? '');

    if (!$csrf_ok) {
        $err_msg = "Invalid request. Please try again.";
    } else {
        $uname = trim($_POST['username'] ?? '');
        $pass  = $_POST['password'] ?? '';

        // Basic checks
        if ($uname === '' || $pass === '') {
            $err_msg = "Please fill in all fields.";
        } elseif (strlen($uname) > 50) {
            $err_msg = "Username is too long.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $uname)) {
            $err_msg = "Username contains invalid characters.";
        } else {
            // Query user record
            $q = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
            $q->bind_param("s", $uname);
            $q->execute();
            $res = $q->get_result();

            if ($res->num_rows === 1) {
                $record = $res->fetch_assoc();

                if (password_verify($pass, $record['password'])) {
                    // Prevent session fixation
                    session_regenerate_id(true);

                    $_SESSION['user']          = $record['username'];
                    $_SESSION['user_id']       = $record['id'];
                    $_SESSION['role']          = $record['role'];
                    $_SESSION['last_activity'] = time();

                    // Audit: successful login
                    $audit = $conn->prepare("INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, 1)");
                    $client_ip = $_SERVER['REMOTE_ADDR'];
                    $audit->bind_param("ss", $uname, $client_ip);
                    $audit->execute();
                    $audit->close();

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $err_msg = "Invalid username or password.";
                }
            } else {
                $err_msg = "Invalid username or password.";
            }

            // Audit: failed login
            if ($err_msg !== '') {
                $audit = $conn->prepare("INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, 0)");
                $client_ip = $_SERVER['REMOTE_ADDR'];
                $audit->bind_param("ss", $uname, $client_ip);
                $audit->execute();
                $audit->close();
            }

            $q->close();
        }
    }

    unset($_SESSION['csrf_token']);
}

// ── Helper: safe output ──
function esc(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Student Management</title>
    <link rel="stylesheet" href="style.css?v=3.0">
</head>
<body>
<div class="auth-wrapper">

    <div class="auth-brand">
        <div class="brand-content">
            <div class="brand-logo">
                <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
            </div>
            <h1>Student Portal</h1>
            <p>A secure management system for student records, courses, and academic data.</p>
            <div class="brand-dots"><span class="active"></span><span></span><span></span></div>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Welcome back</h2>
                <p>Enter your credentials to access the dashboard</p>
            </div>
            <div class="auth-body">

                <?php if ($err_msg !== ''): ?>
                <p class="error"><?= esc($err_msg) ?></p>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <?php csrf_input(); ?>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" placeholder="Enter your username"
                               value="<?= esc($_POST['username'] ?? '') ?>" required maxlength="50">
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Enter your password"
                               required maxlength="255">
                    </div>

                    <button type="submit" name="login" class="btn-full">Sign In</button>
                </form>

                <div class="form-footer">
                    Don't have an account? <a href="register.php">Create one</a>
                </div>
            </div>
        </div>
    </div>

</div>
</body>
</html>
