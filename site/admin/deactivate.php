<?php
require_once "../includes/config.php";

$id = $_GET['id'];
$sql = "UPDATE user SET status='inactive' WHERE id='$id' ";
if ($link->query($sql) === TRUE) {
    echo '<script>window.alert("User Deactivated!");</script>';
    echo '<script>window.location.href="member.php"</script>';
} else {
    echo '<script>window.alert("Error updating record: '.$link->error.'");</script>';
}
