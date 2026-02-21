<?php
// config.php - Database configuration
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Leave empty for XAMPP default
define('DB_NAME', 'studenthub');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Site configuration
define('SITE_NAME', 'StudentHub');
define('SITE_URL', 'http://localhost/studenthub');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>