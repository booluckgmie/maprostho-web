<?php
require_once "../includes/config.php";

// PHP-side password check
$expected_password = "REDACTED";

if (isset($_GET['pw']) && $_GET['pw'] !== $expected_password) {
    echo '<script>alert("Incorrect password."); window.location.href="member.php";</script>';
    exit;
}

if (isset($_GET['id']) && isset($_GET['pw']) && $_GET['pw'] === $expected_password) {
    $id = intval($_GET['id']); // basic sanitization

    $sql = "UPDATE user SET status='active', renewaldate=NOW() WHERE id='$id'";
    
    if ($link->query($sql) === TRUE) {
        echo '<script>alert("User renewed!"); window.location.href="member.php";</script>';
    } else {
        echo '<script>alert("Error updating record: ' . $link->error . '");</script>';
    }
    exit;
}

// If ID is set but no password, prompt for password
if (isset($_GET['id']) && !isset($_GET['pw'])) {
    $id = intval($_GET['id']);
    echo "<script>
        var password = prompt('Enter password to renew this user:');
        if (password !== null) {
            window.location.href = '".$_SERVER['PHP_SELF']."?id=$id&pw=' + encodeURIComponent(password);
        } else {
            window.location.href = 'member.php';
        }
    </script>";
    exit;
}

// If no ID at all
echo '<script>alert("No user ID provided."); window.location.href="member.php";</script>';
?>
