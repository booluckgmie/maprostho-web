<?php
$servername = "maprostho.com.my";
$username = "REDACTED";
$password = "REDACTED";
$database = "REDACTED";

// Create connection
$conn3 = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn3->connect_error) {
    die("Connection failed: " . $conn3->connect_error);
}
?>
