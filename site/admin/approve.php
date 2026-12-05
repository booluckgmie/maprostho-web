<?php
require_once "../includes/config.php";

$datenow = date('F d, Y');
$id = $_GET['id'];
$email = $_GET['email'];

$sql1 = "UPDATE payment SET approved='approved' WHERE id='$id'";
if ($link->query($sql1) === TRUE) {
    $sql2 = "UPDATE user SET renewaldate='$datenow' WHERE email='$email'";
    if ($link->query($sql2) === TRUE) {
        $sqlupdate = "UPDATE user SET status='active' WHERE email='$email'";
        if ($link->query($sqlupdate) === TRUE) {
            echo '<script>window.alert("✅ Payment Approved! Kindly check your inbox for the confirmation email."</script>';
            echo '<script>window.location.href="payment.php"</script>';
        } else {
            echo '<script>window.alert("Payment Approval Failed!");</script>';
            echo '<script>window.location.href="payment.php"</script>';
        }
    } else {
        echo '<script>window.alert("Failed to update date!");</script>';
        echo '<script>window.location.href="payment.php"</script>';
    }
} else {
    echo '<script>window.alert("Failed to update!");</script>';
    echo '<script>window.location.href="payment.php"</script>';
}
