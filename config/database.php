<?php
// Database configuration file
// Update these values according to your MySQL setup

define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "internet_cafe_data");
define("DB_PORT", 3307); // Change to 3307 if using non-default port

// Create database connection with port specification
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error . "<br>Please check your database configuration in config/database.php");
}

// Set charset to UTF-8 for proper character encoding
$conn->set_charset("utf8mb4");
?>