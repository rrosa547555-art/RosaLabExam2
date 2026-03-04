<?php
/*
 * dashboard.php – Main Dashboard View
 * Displays student records with stat overview, admin delete capability.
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

// ── Session timeout: 30 min ──
$session_limit = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $session_limit) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit;
}
$_SESSION['last_activity'] = time();

// ── Helpers ──
function esc(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$current_user = $_SESSION['user'];
$current_role = $_SESSION['role'];
$is_admin     = ($current_role === 'admin');

// ── Handle delete action ──
$feedback = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $feedback = "Invalid request.";
    } elseif (!$is_admin) {
        $feedback = "Access denied. Admin only.";
    } else {
        $target_id = intval($_POST['student_id'] ?? 0);
        if ($target_id > 0) {
            $rm = $conn->prepare("DELETE FROM students WHERE id = ?");
            $rm->bind_param("i", $target_id);
            $rm->execute();
            $rm->close();
            $feedback = "Student deleted successfully.";
        }
    }
    unset($_SESSION['csrf_token']);
}

// ── Fetch stats ──
$r1 = $conn->query("SELECT COUNT(*) AS cnt FROM students");
$student_count = $r1 ? $r1->fetch_assoc()['cnt'] : 0;

$r2 = $conn->query("SELECT COUNT(*) AS cnt FROM courses");
$course_count = $r2 ? $r2->fetch_assoc()['cnt'] : 0;

// ── Fetch student list ──
$sql = "SELECT s.id, s.student_id, s.fullname, s.email,
               c.course_code, c.course_description
        FROM students s
        LEFT JOIN courses c ON s.course_id = c.id
        ORDER BY s.id ASC";
$students = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Student Management</title>
    <link rel="stylesheet" href="style.css?v=3.0">
</head>
<body>
<div class="container-wide">

    <div class="dashboard-navbar">
        <div class="navbar-brand">
            <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
            Student Portal
        </div>
        <div class="navbar-user">
            <div class="user-info">
                <strong><?= esc($current_user) ?></strong>
                <span class="role-badge"><?= esc($current_role) ?></span>
            </div>
            <div class="user-avatar"><?= strtoupper(substr($current_user, 0, 2)) ?></div>
        </div>
    </div>

    <div class="sub-navbar">
        <div class="page-title">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard Overview
        </div>
        <div class="nav-actions">
            <a href="add_student.php" class="btn-nav">
                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add Student
            </a>
            <?php if ($is_admin): ?>
            <a href="backup.php" class="btn-nav">
                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Backup
            </a>
            <?php endif; ?>
            <a href="logout.php" class="btn-logout">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>
    </div>

    <div class="dashboard-content">

        <?php if ($feedback !== ''): ?>
        <p class="success"><?= esc($feedback) ?></p>
        <?php endif; ?>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon indigo">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="stat-info">
                    <h4><?= $student_count ?></h4>
                    <p>Total Students</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rose">
                    <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
                </div>
                <div class="stat-info">
                    <h4><?= $course_count ?></h4>
                    <p>Courses</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon emerald">
                    <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
                <div class="stat-info">
                    <h4>Active</h4>
                    <p>System Status</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Student Records
                </h3>
            </div>

            <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Course Description</th>
                        <?php if ($is_admin): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if ($students && $students->num_rows > 0): ?>
                    <?php while ($s = $students->fetch_assoc()): ?>
                    <tr>
                        <td><?= intval($s['id']) ?></td>
                        <td><?= esc($s['student_id']) ?></td>
                        <td><?= esc($s['fullname']) ?></td>
                        <td><?= esc($s['email']) ?></td>
                        <td><?= esc($s['course_code'] ?? 'N/A') ?></td>
                        <td><?= esc($s['course_description'] ?? 'N/A') ?></td>
                        <?php if ($is_admin): ?>
                        <td>
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this student?');">
                                <?php csrf_input(); ?>
                                <input type="hidden" name="student_id" value="<?= intval($s['id']) ?>">
                                <button type="submit" name="delete_student" class="btn-delete">Delete</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="no-data">No students found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

    </div>
</div>
</body>
</html>
