<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set timezone to prevent date-related errors
date_default_timezone_set('Asia/Ho_Chi_Minh');

try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=websaler;charset=utf8mb4",
        "root",  // Default XAMPP username
        "",      // Default XAMPP empty password
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
    
    // Test the connection
    $pdo->query("SELECT 1");
    
    return $pdo;
} catch(PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Connection failed: " . $e->getMessage());
}