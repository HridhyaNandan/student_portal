<?php
// includes/db.php
// Database configuration

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change if your MySQL user is different
define('DB_PASS', '');           // Change if you have a MySQL password
define('DB_NAME', 'student_portal');

// Create MySQLi connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set charset to UTF-8 for proper encoding
$conn->set_charset("utf8mb4");

// Keep database time calculations aligned with PHP.
$conn->query("SET time_zone = '+00:00'");
?>
