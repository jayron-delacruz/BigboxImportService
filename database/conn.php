<?php
/**
 * DATABASE CONFIGURATION
 * This file is included in other scripts to provide database access
 */
$host = 'localhost';
$dbname = 'bigbox_db'; // Replace with your actual database name
$username = 'root';         // Default XAMPP/WAMP username
$password = '';             // Default XAMPP/WAMP password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    // Set error mode to exception to catch issues early
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Optional: Set default fetch mode to Associative Array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If connection fails, stop execution and show error
    die("Database Connection Failed: " . $e->getMessage());
}
?>