<?php
$servername = "localhost";
$username = "root"; // XAMPP default user
$password = ""; // XAMPP default password is blank
$dbname = "attendance_db"; // The database you just created

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
?>