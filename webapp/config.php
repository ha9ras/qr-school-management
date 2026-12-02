<?php
// ==========================================
// Database Configuration
// ==========================================
// Change these settings to match your XAMPP/MySQL setup

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';  // Default XAMPP password is empty
$DB_NAME = 'school_management';

$DB_PORT = 3307;

// Create connection
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session for login tracking
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
