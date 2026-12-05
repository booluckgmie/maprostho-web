<?php
include('header.php');
if ($admin != true) {
    header("location: index.php");
    exit;
}

//get approval count
$paycount = 0;
$sql = "SELECT * FROM payment where approved='pending' and user_id!=10";
if ($result = mysqli_query($link, $sql)) {
    $rowcount = mysqli_num_rows($result);
    $paycount = $rowcount;
    mysqli_free_result($result);
} else {
    $paycount = 0;
}

//get member count
$membercount = 0;
$sql = "SELECT id FROM user where name!='webmaster'";
if ($result = mysqli_query($link, $sql)) {
    $rowcount = mysqli_num_rows($result);
    $membercount = $rowcount;
    mysqli_free_result($result);
} else {
    $membercount = 0;
}

//get miss pay count
// $misscount = "N/A";
$inactiveUserCount = 0;
$sql = "SELECT id FROM user WHERE status='inactive'";
if ($result = mysqli_query($link, $sql)) {
    $rowcount = mysqli_num_rows($result);
    $inactiveUserCount = $rowcount;
    mysqli_free_result($result);
} else {
    $inactiveUserCount = 0;
}


//get new member count
$newcount = 0;
$ynow = date("Y");
$mnow = date("m");
$sql = "SELECT id FROM user WHERE YEAR(created_at) = " . $ynow . " and MONTH(created_at) = " . $mnow . "";
if ($result = mysqli_query($link, $sql)) {
    $rowcount = mysqli_num_rows($result);
    $newcount = $rowcount;
    mysqli_free_result($result);
} else {
    $newcount = 0;
}

//get events
$sql = "SELECT id FROM posts WHERE category='events'";
if ($result = mysqli_query($link, $sql)) {
    $rowcount = mysqli_num_rows($result);
    $eventcount = $rowcount;
    mysqli_free_result($result);
} else {
    $eventcount = 0;
}

//get news
$postval = "N/A";
$sql = "SELECT timestamp FROM posts where category='news' order by timestamp desc limit 1";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $current = strtotime(date("Y-m-d"));
        $date = strtotime($row["timestamp"]);

        $datediff = $date - $current;
        $difference = floor($datediff / (60 * 60 * 24));

        if (($difference==0)) {
            $postval = $result->num_rows;
        } else {
            $postval = "N/A";
        }
    }
}

?>
<div class="container">
    <div class="row">
        <div class="col-sm-3">
            <?php include('sidenav.php'); ?>
        </div>
        <div class="col-sm-9">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                </div>
            </div>
            <div class="row">
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#DC3545;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Payment Approval</a><br>
                            <b style="font-size:70px;padding-top:-30px"><?php echo $paycount ?></b><br>
                            <a href="payment.php" style="color: #ffffff;opacity: 0.5;">Take Action ></a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#28A745;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Registered Member</a><br>
                            <b style="font-size:70px;padding-top:-30px"><?php echo $membercount ?></b><br>
                            <a href="member.php" style="color: #ffffff;opacity: 0.5;">Show me ></a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#6C757D;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Missed Payment/Inactive</a><br>
                            <b style="font-size:70px;padding-top:-30px"><?php echo $inactiveUserCount ?></b><br>
                            <a href="member.php" style="color: #ffffff;opacity: 0.5;">Show me ></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#343a40;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">New Member</a><br>
                            <b style="font-size:70px;padding-top:-30px"><?php echo $newcount; ?></b><br>
                            <a href="member.php?sort=recent" style="color: #ffffff;opacity: 0.5;">Show me ></a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#007BFF;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Events Posts</a><br>
                            <b style="font-size:70px;padding-top:-30px"><?php echo $eventcount ?></b><br>
                            <a href="activity.php" style="color: #ffffff;opacity: 0.5;">Update Now ></a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#17a2b8;color:#ffffff;height:195px">
                        <div class="card-body">
                            <a style="font-size:18px">Today Posts</a><br>
                            <b style="font-size:70px;padding-top:-30px"><?php echo $postval ?></b><br>
                            <a href="activity.php" style="color: #ffffff;opacity: 0.5;">Post Now ></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#28A745;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Life Member</a><br>
                            <!--<b style="font-size:70px;padding-top:-30px"><?php echo $newcount; ?></b><br>-->
                            <b style="font-size:70px;padding-top:-30px">121</b><br>
                            <a href="#" style="color: #ffffff;opacity: 0.5;">Show me ></a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#6C757D;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Ordinary Member</a><br>
                            <!--<b style="font-size:70px;padding-top:-30px"><?php echo $postval ?></b><br>-->
                            <b style="font-size:70px;padding-top:-30px">75</b><br>
                            <a href="#" style="color: #ffffff;opacity: 0.5;">Inactive - </a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm" style="background-color:#343a40;color:#ffffff;">
                        <div class="card-body">
                            <a style="font-size:18px">Associate Member</a><br>
                            <!--<b style="font-size:70px;padding-top:-30px"><?php echo $postval ?></b><br>-->
                            <b style="font-size:70px;padding-top:-30px">10</b><br>
                            <a href="#" style="color: #ffffff;opacity: 0.5;">Inactive - </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include('footer.php'); ?>