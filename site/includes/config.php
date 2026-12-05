<?php
/* Database credentials for first connection */
define('DB_SERVER', 'REDACTED'); 
define('DB_USERNAME', 'REDACTED');
define('DB_PASSWORD', 'REDACTED');
define('DB_NAME', 'REDACTED');

/* Database credentials for second connection */
define('DB_SERVER_2', 'REDACTED');
define('DB_USERNAME_2', 'REDACTED');
define('DB_PASSWORD_2', 'REDACTED'); 
define('DB_NAME_2', 'REDACTED');

/* Attempt to connect to first MySQL database */
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (!$link) {
    die("ERROR: Could not connect to Database 1. " . mysqli_connect_error());
}

/* Attempt to connect to second MySQL database */
$link2 = mysqli_connect(DB_SERVER_2, DB_USERNAME_2, DB_PASSWORD_2, DB_NAME_2);
if (!$link2) {
    die("ERROR: Could not connect to Database 2. " . mysqli_connect_error());
}
?>
