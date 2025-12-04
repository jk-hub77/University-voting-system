<?php
// config.php - Database configuration
$server = "localhost";
$username = "root"; 
$password = ""; 
$database = "university voting system";

// Create connection
$conn = new mysqli($server, $username, $password, $database);
// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// Set charset to utf8
$conn->set_charset("utf8");
?>