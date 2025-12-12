<?php
// Database configuration
$host = "localhost";      // Usually localhost
$dbname = "dcma";         // Your database name
$username = "root";       // Database username
$password = "";           // Database password

// Create a connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: set character set to UTF-8
$conn->set_charset("utf8");

echo "Connected successfully!";
?>
