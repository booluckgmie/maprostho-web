<?php
$servername = "maprostho.com.my";
$username = "REDACTED";
$password = "REDACTED";
$database = "REDACTED";

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
