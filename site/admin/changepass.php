<?php

include('header.php');
$id = $_SESSION["id"];
?>

<div class="container">
    <div class="row">
        <div class="col-sm-3">
            <?php include('sidenav.php'); ?>
        </div>
        <div class="col-sm-9 mb-4">
            <div class="card">
                <div class="card-body">
                    <h3>Change Account Password</h3>
                    <hr>
                    <form method="post" class="form-horizontal" role="form" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="control-label" for="curpass">Current Password :</label>
                            <input type="password" class="form-control" name="curpass" placeholder="Current Password" required>
                        </div>
                        <div class="form-group">
                            <label class="control-label" for="newpass">New Password :</label>
                            <input type="password" class="form-control" name="newpass" placeholder="New Password" required>
                        </div>
                        <div class="form-group">
                            <label class="control-label" for="confpass">Re-Confirm Password :</label>
                            <input type="password" class="form-control" name="confpass" placeholder="Re-Confirm Password" required>
                        </div>
                        <button type="submit" name="editpass" class="btn btn-primary">Submit</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php

// change pass
if (isset($_POST['editpass'])) {
    $curpass = $_POST['curpass'];
    $newpass = $_POST['newpass'];
    $confpass = $_POST['confpass'];

    $sql = "SELECT password FROM user where id='$id'";
    $result = $link->query($sql);
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $pass = $row["password"];
        }
    }

    if (strlen(trim($confpass)) < 6) {
        echo '<script>window.alert("Password must have atleast 6 characters.");</script>';
    } else {
        $confpasshash = password_hash($confpass, PASSWORD_DEFAULT);
        if ($pass != null || $pass != "") {
            if ($newpass != $confpass) {
                echo '<script>window.alert("Password confirmation not match!");</script>';
            } else {
                $sql = "UPDATE user SET password='REDACTED' WHERE id='$id'";
                if ($link->query($sql) === TRUE) {
                    echo '<script>window.alert("Change Password Success!");</script>';
                    echo '<script>window.location.href="changepass.php"</script>';
                } else {
                    echo '<script>window.alert("Change Password Failed!");</script>';
                    echo '<script>window.location.href="changepass.php"</script>';
                }
            }
        } else {
            echo '<script>window.alert("Your current password entry is wrong!");</script>';
        }
    }
}

include('footer.php');

?>