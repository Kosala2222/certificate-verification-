<?php
/**
 * CPSTL Certificate Verification System
 * Database Connection Configuration
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_USER', 'cpstl_user');
define('DB_PASS', 'CpStlPass123!');
define('DB_NAME', 'cpstl_certs');

try {
    // Establish PDO connection with security configurations
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4", 
        DB_USER, 
        DB_PASS, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Fetch associative arrays
            PDO::ATTR_EMULATE_PREPARES => false, // Use true prepared statements
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
} catch (PDOException $e) {
    // Stop execution on database failure and log error
    error_log("DB Connection Error: " . $e->getMessage());
    die("A database connection error occurred. Please try again later.");
}
