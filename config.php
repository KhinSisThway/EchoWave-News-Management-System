<?php
$host = 'localhost';  // Database host
$dbname = 'try'; // Database name
$username = 'root';  // Database username
$password = '';  // Database password (leave empty if not set)

// Create PDO instance
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Enable error mode for debugging
} catch (PDOException $e) {
    exit("Error connecting to database: " . $e->getMessage());
}
?>
