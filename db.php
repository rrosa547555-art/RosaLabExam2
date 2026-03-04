<?php
/*
 * db.php – Database Connection Handler
 * Establishes a secure MySQLi connection with proper charset.
 */

$db_config = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'infosec_lab'
];

define('DB_HOST', $db_config['host']);
define('DB_USER', $db_config['user']);
define('DB_PASS', $db_config['pass']);
define('DB_NAME', $db_config['name']);

$conn = new mysqli($db_config['host'], $db_config['user'], $db_config['pass'], $db_config['name']);

if ($conn->connect_error) {
    error_log("DB Error: " . $conn->connect_error);
    die("Connection failed. Please try again later.");
}

$conn->set_charset("utf8mb4");
