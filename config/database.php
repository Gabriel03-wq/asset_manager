<?php
// config/database.php

$host = "localhost";
$username = "root";
$password = ""; // Default XAMPP password is empty
$dbname = "asset_db";

try {
    // We use PDO (PHP Data Objects) because it is secure against SQL Injection
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    
    // Set error mode to exception so we can catch database errors easily
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // If connection fails, stop the app and show the error
    die("Database Connection Failed: " . $e->getMessage());
}
?>