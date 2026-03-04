<?php
/*
 * register.php – New User Registration
 * Securely creates accounts with hashed passwords and input validation.
 */

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

include 'db.php';
include 'csrf.php';

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}

$err_msg  = "";
$ok_msg   = "";

// ── Process registration ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $err_msg = "Invalid request. Please try again.";
    } else {
        $uname       = trim($_POST['username'] ?? '');
        $mail        = trim($_POST['email'] ?? '');
        $pass        = $_POST['password'] ?? '';
        $pass_confirm = $_POST['confirm_password'] ?? '';

        // Validate fields
        if ($uname === '' || $mail === '' || $pass === '' || $pass_confirm === '') {
            $err_msg = "Please fill in all fields.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $uname)) {
            $err_msg = "Username must be 3-50 characters (letters, numbers, underscores only).";
        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $err_msg = "Please enter a valid email address.";
        } elseif (strlen($pass) < 8) {
            $err_msg = "Password must be at least 8 characters long.";
        } elseif ($pass !== $pass_confirm) {
            $err_msg = "Passwords do not match.";
        } else {
            // Duplicate check
            $dup = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $dup->bind_param("ss", $uname, $mail);
            $dup->execute();
            $dup_res = $dup->get_result();

            if ($dup_res->num_rows > 0) {
                $err_msg = "Username or email already exists.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);

                $ins = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'user')");
                $ins->bind_param("sss", $uname, $hash, $mail);

                if ($ins->execute()) {
                    $ok_msg = "Registration successful! You can now login.";
                } else {
                    $err_msg = "Registration failed. Please try again.";
                }
                $ins->close();
            }
            $dup->close();
        }
    }

    unset($_SESSION['csrf_token']);
}

// ── Helper ──
function esc(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Student Management</title>
    <link rel="stylesheet" href="style.css?v=3.0">
</head>
<body>
<div class="auth-wrapper">

    <div class="auth-brand">
        <div class="brand-content">
            <div class="brand-logo">
                <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
            </div>
            <h1>Join the Portal</h1>
            <p>Create your account to start managing student records securely and efficiently.</p>
            <div class="brand-dots"><span></span><span class="active"></span><span></span></div>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Create account</h2>
                <p>Fill in the details below to register</p>
            </div>
            <div class="auth-body">

                <?php if ($err_msg !== ''): ?>
                <p class="error"><?= esc($err_msg) ?></p>
                <?php endif; ?>

                <?php if ($ok_msg !== ''): ?>
                <p class="success"><?= esc($ok_msg) ?></p>
                <?php endif; ?>

                <form method="POST" action="register.php">
                    <?php csrf_input(); ?>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" placeholder="Choose a username"
                               value="<?= esc($_POST['username'] ?? '') ?>" required maxlength="50">
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="Enter your email"
                               value="<?= esc($_POST['email'] ?? '') ?>" required maxlength="100">
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Min. 8 characters"
                               required minlength="8">
                    </div>

                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Re-enter password"
                               required minlength="8">
                    </div>

                    <button type="submit" name="register" class="btn-full">Create Account</button>
                </form>

                <div class="form-footer">
                    Already have an account? <a href="login.php">Sign in</a>
                </div>
            </div>
        </div>
    </div>

</div>
</body>
</html>
