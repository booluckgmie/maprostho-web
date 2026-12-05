<?php
$servername = "maprostho.com.my";
$username = "REDACTED";
$password = "REDACTED";
$database = "REDACTED";

// Create connection
$conn2 = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn2->connect_error) {
    die("Connection failed: " . $conn2->connect_error);
}
?>
