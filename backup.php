<?php
/*
 * backup.php – Database Backup Utility
 * Admin-only page to export the database using mysqldump.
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

// ── Admin only ──
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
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

$notice = "";

// ── Execute backup ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['backup'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $notice = '<span class="error">Invalid CSRF token.</span>';
    } else {
        $bk_dir = __DIR__ . '/backups/';

        if (!is_dir($bk_dir)) {
            mkdir($bk_dir, 0755, true);
        }

        $bk_file = $bk_dir . 'infosec_lab_' . date('Y-m-d_H-i-s') . '.sql';
        $cmd     = "mysqldump --user=root --password= --host=localhost infosec_lab > \"$bk_file\"";

        exec($cmd, $out, $ret);

        if ($ret === 0 && file_exists($bk_file) && filesize($bk_file) > 0) {
            $notice = '<span class="success">Backup created successfully: ' . esc(basename($bk_file)) . '</span>';
        } else {
            $notice = '<span class="error">Backup failed. Make sure mysqldump is available.</span>';
        }
    }

    unset($_SESSION['csrf_token']);
}

// ── Gather existing backups ──
$existing = [];
$bk_dir   = __DIR__ . '/backups/';
if (is_dir($bk_dir)) {
    $found = glob($bk_dir . '*.sql');
    if ($found !== false) {
        rsort($found);
        $existing = $found;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup — Student Management</title>
    <link rel="stylesheet" href="style.css?v=3.0">
</head>
<body>
<div class="backup-wrapper">
    <div class="backup-card">
        <div class="backup-header">
            <h2>
                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Database Backup
            </h2>
            <a href="dashboard.php">&larr; Back to Dashboard</a>
        </div>
        <div class="backup-body">

            <?php if ($notice !== ''): ?>
            <p class="notice"><?= $notice ?></p>
            <?php endif; ?>

            <div class="backup-info">
                <h3>Backup Strategy</h3>
                <table class="info-table">
                    <tr><th>Type</th><th>Frequency</th><th>Retention</th><th>Storage</th></tr>
                    <tr><td>Full Backup</td><td>Daily</td><td>30 days</td><td>Local + Cloud</td></tr>
                    <tr><td>Incremental</td><td>Every 6 hours</td><td>7 days</td><td>Local</td></tr>
                    <tr><td>Transaction Log</td><td>Every 15 min</td><td>48 hours</td><td>Local</td></tr>
                </table>

                <h3>Automated Scheduler</h3>
                <code class="backup-command">crontab: 0 2 * * * /usr/bin/mysqldump --user=root infosec_lab &gt; /backups/daily_$(date +\%F).sql</code>
            </div>

            <form method="POST" action="backup.php">
                <?php csrf_input(); ?>
                <button type="submit" name="backup" class="btn-full">
                    <svg viewBox="0 0 24 24" width="16" height="16" style="vertical-align:middle;margin-right:6px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Create Backup Now
                </button>
            </form>

            <?php if (!empty($existing)): ?>
            <div class="backup-list">
                <h3>Existing Backups</h3>
                <ul>
                    <?php foreach ($existing as $bf): ?>
                    <li>
                        <span class="backup-filename"><?= esc(basename($bf)) ?></span>
                        <span class="backup-size">(<?= number_format(filesize($bf) / 1024, 1) ?> KB)</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
