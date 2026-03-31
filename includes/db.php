<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "2.0carpool";

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
