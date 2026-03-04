<?php
/*
 * delete_student.php – Handles student deletion (POST only, admin-restricted)
 */
session_start();
include 'db.php';

// Must be logged in
if (!isset($_SESSION['user'], $_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Admin restriction
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Reject non-POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$sid = intval($_POST['student_id'] ?? 0);

if ($sid > 0) {
    $q = $conn->prepare("DELETE FROM students WHERE id = ?");
    $q->bind_param("i", $sid);
    $q->execute();
    $q->close();
}

header("Location: dashboard.php");
exit;
