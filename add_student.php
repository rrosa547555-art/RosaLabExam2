<?php
/*
 * add_student.php – Insert New Student Record
 * Validates input, checks duplicates, and inserts via prepared statement.
 */

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

include 'db.php';
include 'csrf.php';

// ── Auth guard ──
if (!isset($_SESSION['user'], $_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// ── Session timeout ──
$session_limit = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $session_limit) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit;
}
$_SESSION['last_activity'] = time();

// ── Helper ──
function esc(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

$err_msg = "";
$ok_msg  = "";

// ── Load available courses ──
$course_rows = [];
$cq = $conn->query("SELECT id, course_code, course_description FROM courses ORDER BY course_code");
while ($cr = $cq->fetch_assoc()) {
    $course_rows[] = $cr;
}

// ── Process form ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $err_msg = "Invalid request. Please try again.";
    } else {
        $sid      = trim($_POST['student_id'] ?? '');
        $fname    = trim($_POST['fullname'] ?? '');
        $mail     = trim($_POST['email'] ?? '');
        $crs_id   = intval($_POST['course_id'] ?? 0);

        if ($sid === '' || $fname === '' || $mail === '') {
            $err_msg = "Please fill in all required fields.";
        } elseif (strlen($sid) > 50) {
            $err_msg = "Student ID is too long (max 50 characters).";
        } elseif (strlen($fname) > 100) {
            $err_msg = "Full name is too long (max 100 characters).";
        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $err_msg = "Please enter a valid email address.";
        } elseif ($crs_id <= 0) {
            $err_msg = "Please select a course.";
        } else {
            // Duplicate check
            $chk = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
            $chk->bind_param("s", $sid);
            $chk->execute();

            if ($chk->get_result()->num_rows > 0) {
                $err_msg = "Student ID already exists.";
            } else {
                $ins = $conn->prepare(
                    "INSERT INTO students (student_id, fullname, email, course_id, created_by) VALUES (?, ?, ?, ?, ?)"
                );
                $uid = $_SESSION['user_id'];
                $ins->bind_param("sssii", $sid, $fname, $mail, $crs_id, $uid);

                if ($ins->execute()) {
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $err_msg = "Failed to add student. Please try again.";
                }
                $ins->close();
            }
            $chk->close();
        }
    }

    unset($_SESSION['csrf_token']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student — Student Management</title>
    <link rel="stylesheet" href="style.css?v=3.0">
</head>
<body>
<div class="form-wrapper">
    <div class="form-card">
        <div class="form-header">
            <h2>
                <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                New Student
            </h2>
            <a href="dashboard.php">&larr; Back</a>
        </div>
        <div class="form-body">

            <?php if ($err_msg !== ''): ?>
            <p class="error"><?= esc($err_msg) ?></p>
            <?php endif; ?>

            <?php if ($ok_msg !== ''): ?>
            <p class="success"><?= esc($ok_msg) ?></p>
            <?php endif; ?>

            <form method="POST" action="add_student.php">
                <?php csrf_input(); ?>

                <div class="form-group">
                    <label>Student ID</label>
                    <input type="text" name="student_id" placeholder="e.g., 2024-0001"
                           value="<?= esc($_POST['student_id'] ?? '') ?>" required maxlength="50">
                </div>

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" placeholder="Enter full name"
                           value="<?= esc($_POST['fullname'] ?? '') ?>" required maxlength="100">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter email address"
                           value="<?= esc($_POST['email'] ?? '') ?>" required maxlength="100">
                </div>

                <div class="form-group">
                    <label>Course</label>
                    <select name="course_id" required>
                        <option value="">-- Select Course --</option>
                        <?php foreach ($course_rows as $c): ?>
                        <option value="<?= intval($c['id']) ?>"
                            <?= (intval($_POST['course_id'] ?? 0) === intval($c['id'])) ? 'selected' : '' ?>>
                            <?= esc($c['course_code'] . ' - ' . $c['course_description']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" name="add" class="btn-full">Add Student</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
