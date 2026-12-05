<?php
include('header.php');

$id = $_SESSION["id"];
$sql = "SELECT * FROM user where id='" . $id . "'";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        //personal
        $img = $row["img"];
        $title = $row["title"];
        $name = $row["name"];
        $ic = $row["ic"];
        $email = $row["email"];
        $sex = $row["sex"];
        $add1 = $row["ad_st1"];
        $add2 = $row["ad_st2"];
        $postcode = $row["postcode"];
        $city = $row["city"];
        $state = $row["state"];
        $mtel = $row["mtel"];
        $otel = $row["otel"];
        $fax = $row["fax"];
        //career & edu
        $mdc = $row["mdc_no"];
        $practice = $row["practice"];
        $org = $row["organization"];
        $cert1 = $row["cert1"];
        $uni1 = $row["uni1"];
        $grad1 = $row["grad1"];
        $cert2 = $row["cert2"];
        $uni2 = $row["uni2"];
        $grad2 = $row["grad2"];
        //membership info
        $create = $row["created_at"];
        $join = $row["joindate"];
        $renew = $row["renewaldate"];
        $status = $row["status"];
        $type = $row["type"];
    }
}

$yearnow = date("Y");
$sql = "SELECT renewaldate FROM user where id='" . $id . "'";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $renewdate = strtotime($row["renewaldate"]);
        if (date("Y", $renewdate) >= $yearnow) {
            $sqlupdate = "UPDATE user SET status='active' WHERE id='$id'";
            if ($link->query($sqlupdate) === TRUE) {
                echo "<script>console.log('user status update success');</script>";
            }else{
                echo "<script>console.log('user status update failed');</script>";
            }
            $stat = "<b style='color:blue'>Active</b>";
        } else {
            $sqlupdate = "UPDATE user SET status='inactive' WHERE id='$id'";
            if ($link->query($sqlupdate) === TRUE) {
                echo "<script>console.log('user status update success');</script>";
            }else{
                echo "<script>console.log('user status update failed');</script>";
            }
            $stat = "<b style='color:red'>Inactive</b>";
        }
    }
}

?>

<div class="container mb-5">
    <div class="card border-0 shadow-sm mb-4 hero">
        <div class="card-body">
            <h3>Welcome
                <b>
                    <?php echo $name; ?>
                </b>
            </h3>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-3">
            <div class="card border-0 shadow-sm bg-dark">
                <div class="card-body">
                    <small class="text-muted">Navigation</small>
                    <hr style="background-color: #666666;">
                    <div class="nav flex-column nav-pills mt-3" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <a class="nav-link active" id="v-pills-profile-tab" data-toggle="pill" href="#v-pills-profile" role="tab" aria-controls="v-pills-profile" aria-selected="true"><i class="fas fa-user"></i>&nbsp;&nbsp;&nbsp;My Profile</a>
                        <a class="nav-link" id="v-pills-payment-tab" data-toggle="pill" href="#v-pills-payment" role="tab" aria-controls="v-pills-payment" aria-selected="false"><i class="fas fa-money-check-alt"></i>&nbsp;&nbsp;My Payment</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="tab-content" id="v-pills-tabContent">
                        <div class="tab-pane fade show active" id="v-pills-profile" role="tabpanel" aria-labelledby="v-pills-profile-tab">
                            <div class="row">
                                <div class="col-sm-9">
                                    <h3>My Profile</h3>
                                </div>
                                <div class="col-sm-3">
                                        <?php
                                        // Ensure $btndisable is always defined
                                        $btndisable = "";
                                        if ($name == "REDACTED") {
                                            $btndisable = "disabled";
                                        }
                                        ?>
                                        <a class="btn btn-outline-info btn-block <?php echo $btndisable; ?>" data-toggle="modal" data-target="#editprofile<?php echo $id; ?>">
                                            <i class="far fa-edit"></i>&nbsp;&nbsp;Edit Profile
                                        </a>
                                    </div>
                                    <!--Edit Item Modal -->
                                    <div id="editprofile<?php echo $id; ?>" class="modal fade" role="dialog">
                                        <form method="post" class="form-horizontal" role="form">
                                            <div class="modal-dialog modal-lg">
                                                <!-- Modal content-->
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h4 class="modal-title" style="color: white;">Edit Profile</h4>
                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="edit-id" value="<?php echo $id; ?>">
                                                        <div class="card shadow-sm">
                                                            <div class="card-body">
                                                                <h5>Personal Details</h5>
                                                                <hr>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="name">Name :</label>
                                                                    <input type="text" class="form-control" name="name" value="<?php echo $name; ?>" placeholder="Name" required autofocus>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="title">Title :</label>
                                                                    <select name="title" class="form-control">
                                                                        <option value="" disabled selected>Select Your Title</option>
                                                                        <option value="Dr.">Dr.</option>
                                                                        <option value="Mr.">Mr.</option>
                                                                        <option value="Mdm.">Mdm.</option>
                                                                        <option value="Prof.">Prof.</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="ic">IC :</label>
                                                                    <input type="text" class="form-control" name="ic" value="<?php echo $ic; ?>" placeholder="IC">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="email">Email :</label>
                                                                    <input type="email" class="form-control" name="email" value="<?php echo $email; ?>" placeholder="Email" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="sex">Gender :</label>
                                                                    <select name="sex" class="form-control">
                                                                        <option value="" disabled selected>Select Your Gender</option>
                                                                        <option value="Male">Male</option>
                                                                        <option value="Female">Female</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="">Address :</label>
                                                                    <input type="text" class="form-control" name="add1" value="<?php echo $add1; ?>" placeholder="Street Address 1"><br>
                                                                    <input type="text" class="form-control" name="add2" value="<?php echo $add2; ?>" placeholder="Street Address 2"><br>
                                                                    <div class="row">
                                                                        <div class="col">
                                                                            <label for="">Postcode :</label>
                                                                            <input type="text" class="form-control" name="postcode" value="<?php echo $postcode; ?>" placeholder="Postcode">
                                                                        </div>
                                                                        <div class="col">
                                                                            <label for="">Region :</label>
                                                                            <input type="text" class="form-control" name="city" value="<?php echo $city; ?>" placeholder="City">
                                                                        </div>
                                                                        <div class="col">
                                                                            <label for="">State :</label>
                                                                            <input type="text" class="form-control" name="state" value="<?php echo $state; ?>" placeholder="State">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        <div class="col">
                                                                            <label class="control-label" for="">Mobile No. :</label>
                                                                            <input type="text" class="form-control" name="mtel" value="<?php echo $mtel; ?>" placeholder="Mobile Phone No."><br>
                                                                        </div>
                                                                        <div class="col">
                                                                            <label class="control-label" for="">Office No. :</label>
                                                                            <input type="text" class="form-control" name="otel" value="<?php echo $otel; ?>" placeholder="Office Phone No."><br>
                                                                        </div>
                                                                        <div class="col">
                                                                            <label class="control-label" for="">Fax :</label>
                                                                            <input type="text" class="form-control" name="fax" value="<?php echo $fax; ?>" placeholder="Fax No."><br>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <br>
                                                        <div class="card shadow-sm">
                                                            <div class="card-body">
                                                                <h5>Career & Education</h5>
                                                                <hr>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="name">MDC. No :</label>
                                                                    <input type="text" class="form-control" name="mdc" value="<?php echo $mdc; ?>" placeholder="MDC No.">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="">Practice :</label>
                                                                    <select name="practice" class="form-control">
                                                                        <option value="" disabled selected>Select Practice</option>
                                                                        <option value="private">Private</option>
                                                                        <option value="government">Government</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="control-label" for="name">Organization :</label>
                                                                    <input type="text" class="form-control" name="org" value="<?php echo $org; ?>" placeholder="Organization">
                                                                </div>
                                                                <div class="card">
                                                                    <div class="card-body">
                                                                        <div class="form-group">
                                                                            <div class="row">
                                                                                <div class="col">
                                                                                    <label class="control-label" for="name">Certificate :</label>
                                                                                    <input type="text" class="form-control" name="cert1" value="<?php echo $cert1; ?>" placeholder="Certificate">
                                                                                </div>
                                                                                <div class="col">
                                                                                    <label class="control-label" for="name">University :</label>
                                                                                    <input type="text" class="form-control" name="uni1" value="<?php echo $uni1; ?>" placeholder="University Name">
                                                                                </div>
                                                                                <div class="col">
                                                                                    <label class="control-label" for="name">Graduation Year :</label>
                                                                                    <input type="text" class="form-control" name="grad1" value="<?php echo $grad1; ?>" placeholder="Graduation Year">
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <br>
                                                                <div class="card">
                                                                    <div class="card-body">
                                                                        <div class="form-group">
                                                                            <div class="row">
                                                                                <div class="col">
                                                                                    <label class="control-label" for="name">Certificate :</label>
                                                                                    <input type="text" class="form-control" name="cert2" value="<?php echo $cert2; ?>" placeholder="Certificate">
                                                                                </div>
                                                                                <div class="col">
                                                                                    <label class="control-label" for="name">University :</label>
                                                                                    <input type="text" class="form-control" name="uni2" value="<?php echo $uni2; ?>" placeholder="University Name">
                                                                                </div>
                                                                                <div class="col">
                                                                                    <label class="control-label" for="name">Graduation Year :</label>
                                                                                    <input type="text" class="form-control" name="grad2" value="<?php echo $grad2; ?>" placeholder="Graduation Year">
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="submit" class="btn btn-primary" name="submiteditprofile">Update Profile</button>
                                                        <button type="button" class="btn btn-warning" data-dismiss="modal">Cancel</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <?php
                            if ($name == "REDACTED") {
                                echo "<br><br><center><h3 class='text-muted'>This section is not applicable for Admin</h3></center><br><br>";
                            } else {
                            ?>
                                <div class="card shadow-sm m-2">
                                    <div class="card-body">
                                        <h5>Personal Info</h5>
                                        <hr>
                                        <center>
                                            <?php
                                            if ($img == "" || $img == null) {
                                                echo '<img src="../img/user.jpg" alt="" width="auto" height="150px" style="border-radius: 50%;">';
                                            } else {
                                                echo '<img src="' . $img . '" alt="" width="auto" height="150px" style="border-radius: 50%;">';
                                            }
                                            ?>
                                        </center>
                                        <br>
                                        <div class="row">
                                            <div class="col-sm-6">
                                                Name : <b><?php echo $name; ?></b><br>
                                                Title : <b><?php echo $title; ?></b><br>
                                                IC : <b><?php echo $ic; ?></b><br>
                                                Email : <b><?php echo $email; ?></b><br>
                                            </div>
                                            <div class="col-sm-6">
                                                Gender : <b><?php echo $sex; ?></b><br>
                                                Mobile Phone : <b><?php echo $mtel; ?></b><br>
                                                Office Tel. : <b><?php echo $otel; ?></b><br>
                                                Fax : <b><?php echo $fax; ?></b><br>
                                            </div>
                                        </div>
                                        Address : <br><b><?php echo $add1 . ", " . $add2 . ", " . $postcode . ", " . $city . ", " . $state ?></b>
                                    </div>
                                </div>
                                <div class="card shadow-sm m-2">
                                    <div class="card-body">
                                        <h5>Career & Education</h5>
                                        <hr>
                                        MDC No. : <b><?php echo $mdc; ?></b><br>
                                        Practice : <b><?php echo $practice; ?></b><br>
                                        Organization : <b><?php echo $org; ?></b><br><br>

                                        <div class="card m-2" style="background-color:bisque">
                                            <div class="card-body">
                                                University : <b><?php echo $uni1; ?></b><br>
                                                Graduation : <b><?php echo $grad1; ?></b><br>
                                                Certification : <b><?php echo $cert1; ?></b><br>
                                            </div>
                                        </div>
                                        <div class="card m-2" style="background-color:bisque">
                                            <div class="card-body">
                                                University : <b><?php echo $uni2; ?></b><br>
                                                Graduation : <b><?php echo $grad2; ?></b><br>
                                                Certification : <b><?php echo $cert2; ?></b><br>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card shadow-sm m-2">
                                    <div class="card-body">
                                        <h5>Membership Info</h5>
                                        <hr>
                                        Created Account On: <b><?php echo htmlspecialchars($create); ?></b><br>
                                        Join MAP: <b><?php echo htmlspecialchars($join); ?></b><br>
                                        Membership Type: <b><?php echo htmlspecialchars($type); ?></b><br>
                                        Last Renewal: <b><?php echo htmlspecialchars($renew); ?></b><br>
                                        Next Renewal Cost: <b>
                                            <?php
                                            $typelo = strtolower($type);
                                            switch ($typelo) {
                                                case "student":
                                                    echo "RM 30.00";
                                                    break;
                                                case "ordinary":
                                                    echo "RM 80.00";
                                                    break;
                                                case "associate":
                                                    echo "RM 80.00";
                                                    break;
                                                case "life":
                                                    echo "RM 880.00";
                                                    break;
                                                default:
                                                    echo "Please contact the management for renewal cost.";
                                            }
                                            ?>
                                            &nbsp;&nbsp;
                                            <?php if (isset($id) && $id > 0): ?>
                                                <?php if ($status !== 'active'): ?>
                                                    <a href="renewal.php?id=<?= htmlspecialchars($id) ?>" class="btn btn-warning btn-sm">Renew via Billplz</a>
                                                <?php else: ?>
                                                    <button class="btn btn-danger btn-sm" disabled>Renew via Billplz</button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </b><br>
                                        Account Status: <b style='<?php echo ($status === 'active') ? "color: blue;" : ""; ?>'>
                                            <?php echo htmlspecialchars($status); ?>
                                        </b><br>
                                    </div>
                                </div>
                            <?php
                            }
                            ?>

                        </div>
                        <div class="tab-pane fade" id="v-pills-payment" role="tabpanel" aria-labelledby="v-pills-payment-tab">
                            <div class="row">
                                <div class="col-sm-9">
                                    <h3>My Payment</h3>
                                </div>
                                <div class="col-sm-3">
                                    <?php if ($name != "REDACTED") {
                                        echo '<a class="btn btn-outline-info btn-block" data-toggle="modal" data-target="#addpay"><i class="fas fa-money-check-alt"></i>&nbsp;&nbsp;Add Payment</a>';
                                    } else {
                                        echo '';
                                    } ?>
                                </div>
                                <!--create events Modal -->
                                <div id="addpay" class="modal fade" role="dialog">
                                    <div class="modal-dialog modal-lg">
                                        <!-- Modal content-->
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h4 class="modal-title" style="color: white;">Add Payment</h4>
                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                            </div>
                                            <div class="modal-body">
                                                <form method="post" action="index.php" class="form-horizontal" role="form" enctype="multipart/form-data">
                                                    <div class="form-group">
                                                        <label class="control-label" for="receipt">Receipt Image :</label><br>
                                                        <input type="file" name="receipt">
                                                        <i class="text-muted">* Make sure uploaded image or pdf are not blurry.</i>
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="message">Payment Description :</label>
                                                        <textarea class="form-control" id="body" name="desc" rows="5" placeholder="Type your payment description"></textarea>
                                                    </div>
                                                    <button type="submit" name="addpay" class="btn btn-primary">Submit</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <br>
                            <div class="card" style="background-color:bisque">
                                <div class="card-body">
                                    <h5>Online Transfer / Bank Transfer / Overseas Transfer Payee</h5>
                                    <hr>
                                    <p>Pay To:<br>
                                        <b>MALAYSIAN ASSOCIATION FOR PROSTHODONTICS</b><br><br>
                                        Account number: <b>3168508600</b><br>
                                        Bank: <b>PUBLIC BANK BERHAD</b><br>
                                        Branch: <b>BUKIT DAMANSARA BRANCH</b><br>
                                        Swift code: <b>PBBEMYKL</b><br>
                                        Address of Bank: <br><b>36-40 MEDAN SETIA 2, PLAZA DAMANSARA, BUKIT DAMANSARA <br>50490 KUALA LUMPUR MALAYSIA</b><br><br>
                                    </p>                             
									
								</div>
								<div><br></div>
                            </div>
                            <br>
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th scope="col">Uploaded Date</th>
                                        <th scope="col">Receipt</th>
                                        <th scope="col">Payment Description</th>
                                        <th scope="col">Admin Approval</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if ($name == "REDACTED") {
                                        echo "<br><br><center><h3 class='text-muted'>This section is not applicable for Admin</h3></center><br><br>";
                                    } else {
                                        $sql = "SELECT uploaded_date, receipt_img, payment_desc, approved FROM payment WHERE user_id='" . $id . "' order by uploaded_date desc";
                                        $result = $link->query($sql);
                                        if ($result->num_rows > 0) {
                                            while ($row = $result->fetch_assoc()) {

                                                echo '
                                                    <tr>
                                                        <td>' . $row["uploaded_date"] . '</td>
                                                        <td><a href="' . $row["receipt_img"] . '" target="_blank">View receipt</a></td>
                                                        <td>' . $row["payment_desc"] . '</td>
                                                        <td>';
                                                if ($row["approved"] == "approved") {
                                                    echo "<p style='color:#28a745'><i class='fas fa-check-circle'></i>&nbsp;&nbsp;Approved</div>";
                                                } else {
                                                    echo "<p style='color:#dc3545'><i class='fas fa-pause-circle'></i>&nbsp;&nbsp;Pending</div>";
                                                }

                                                echo '</td>
                                                    </tr>
                                                ';
                                            }
                                        } else {
                                            echo '
                                                    <tr>
                                                        <td colspan="4">No payment record yet</td>
                                                    </tr>
                                                ';
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php

if (isset($_POST['addpay'])) {

    $desc = mysqli_real_escape_string($link, $_POST['desc']);
    $img = $name . '_' . $_FILES['receipt']['name'];
    $target = "../img/receipt/" . basename($img);
    $imageFileType = strtolower(pathinfo($target, PATHINFO_EXTENSION));

    if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" && $imageFileType != "pdf") {
        echo '<script>window.alert("Please select image type file only : jpg, jpeg, gif, png, pdf");</script>';
    } else {
        $sql = "INSERT INTO payment (user_id,receipt_img, approved, payment_desc) VALUES ('$id','$target','pending','$desc')";
        mysqli_query($link, $sql);
        if (move_uploaded_file($_FILES['receipt']['tmp_name'], $target)) {
            echo '<script>window.alert("Payment Recorded");</script>';
            echo '<script>window.location.href="index.php"</script>';
        } else {
            echo '<script>window.alert("Payment Upload Failed!");</script>';
            echo '<script>window.location.href="index.php"</script>';
        }
    }
}


// Update profile
if (isset($_POST['submiteditprofile'])) {
    $pid = $_POST['edit-id'];
    $pname = $_POST['name'];
    $ptitle = $_POST['title'];
    $pic = $_POST['ic'];
    $pemail = $_POST['email'];
    $psex = $_POST['sex'];
    $padd1 = $_POST['add1'];
    $padd2 = $_POST['add2'];
    $ppostcode = $_POST['postcode'];
    $pcity = $_POST['city'];
    $pstate = $_POST['state'];
    $pmtel = $_POST['mtel'];
    $potel = $_POST['otel'];
    $pfax = $_POST['fax'];
    $pmdc = $_POST['mdc'];
    $ppractice = $_POST['practice'];
    $porg = $_POST['org'];
    $pcert1 = $_POST['cert1'];
    $puni1 = $_POST['uni1'];
    $pgrad1 = $_POST['grad1'];
    $pcert2 = $_POST['cert2'];
    $puni2 = $_POST['uni2'];
    $pgrad2 = $_POST['grad2'];

	if($ptitle == "" || $ptitle == null){
		$ptitle = "";
	}
    if($pic == "" || $pic == null){
		$pic = "";
	}
    if($psex == "" || $psex == null){
		$psex = "";
	}
    if($padd1 == "" || $padd1 == null){
		$padd1 = "";
	}
    if($padd2 == "" || $padd2 == null){
		$padd2 = "";
	}
    if($ppostcode == "" || $ppostcode == null){
		$ppostcode = 0;
	}
    if($pcity == "" || $pcity == null){
		$pcity = "";
	}
    if($pstate == "" || $pstate == null){
		$pstate = "";
	}
    if($pmtel == "" || $pmtel == null){
		$pmtel = "";
	}
    if($potel == "" || $potel == null){
		$potel = "";
	}
    if($pfax == "" || $pfax == null){
		$pfax = "";
	}
    if($pmdc == "" || $pmdc == null){
		$pmdc = 0;
	}
    if($ppractice == "" || $ppractice == null){
		$ppractice = "";
	}
    if($porg == "" || $porg == null){
		$porg = "";
	}
    if($pcert1 == "" || $pcert1 == null){
		$pcert1 = "";
	}
    if($puni1 == "" || $puni1 == null){
		$puni1 = "";
	}
    if($pgrad1 == "" || $pgrad1 == null){
		$pgrad1 = 0;
	}
    if($pcert2 == "" || $pcert2 == null){
		$pcert2 = "";
	}
    if($puni2 == "" || $puni2 == null){
		$puni2 = "";
	}
    if($pgrad2 == "" || $pgrad2 == null){
		$pgrad2 = 0;
	}
	
    $sql = "UPDATE user SET name='$pname',title='$ptitle',ic='$pic',email='$pemail',sex='$psex',ad_st1='$padd1',ad_st2='$padd2',postcode='$ppostcode',city='$pcity',
    state='$pstate',mtel='$pmtel',otel='$potel',fax='$pfax',mdc_no='$pmdc',practice='$ppractice',organization='$porg',cert1='$pcert1',uni1='$puni1',grad1='$pgrad1',
    cert2='$pcert2',uni2='$puni2',grad2='$pgrad2' WHERE id='$pid'";

    if ($link->query($sql) === TRUE) {
        echo '<script>window.alert("Profile Update Success!");</script>';
        echo '<script>window.location.href="index.php"</script>';
    } else {
        echo '<script>window.alert("Profile Update Failed!");</script>';
        echo '<script>window.location.href="index.php"</script>';
		//echo "Error updating record: " . $link->error;
    }
}


include('footer.php');

?>