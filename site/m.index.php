<?php
// Initialize the session
session_start();

// Include config file
require_once "includes/config.php";

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    //check roles
    $sql = "SELECT user_id FROM roles WHERE user_id = ?";
    $admin = false;

    if ($stmt = mysqli_prepare($link, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "s", $param_id);

        // Set parameters
        $param_id = $_SESSION["id"];

        // Attempt to execute the prepared statement
        if (mysqli_stmt_execute($stmt)) {
            // Store result
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) == 1) {
                $admin = true;
            } else {
                $admin = false;
            }
        } else {
            echo "Oops! Something went wrong. Please try again later.";
        }
    }
}

//news
$sql = "SELECT title FROM posts where category='news' order by timestamp desc limit 1";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $titlenews = $row["title"];
    }
} else {
    $titlenews = 'No News Yet';
}

//events
$sql = "SELECT title FROM posts where category='events' order by timestamp desc limit 1";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $titleevent = $row["title"];
    }
} else {
    $titleevent = 'No Events Yet';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Malaysian Association of Prosthodontics Dentistry</title>
    <link rel="icon" type="image/svg" href="img/logo3.svg" />
    <link rel="stylesheet" href="css/m.style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/css/bootstrap.min.css" integrity="sha384-TX8t27EcRE3e/ihU7zmQxVncDAy5uIKz4rEkgIXeMed4M0jlfIDPvg6uqKI2xXr2" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" integrity="sha512-+4zCK9k+qNFUR5X+cKL9EIR+ZOhtIloNl9GIKS57V1MyNsYpYcUrUeQc9vNfzsWfV28IaLL3i96P9sdNyeRssA==" crossorigin="anonymous" />
</head>

<body>
    <!-- Modal -->
<!--<div class="modal fade" id="imagePopup" tabindex="-1" role="dialog" aria-labelledby="imagePopupLabel" aria-hidden="true">-->
<!--  <div class="modal-dialog modal-dialog-centered" role="document">-->
<!--    <div class="modal-content">-->
<!--      <div class="modal-header">-->
<!--        <h5 class="modal-title" id="imagePopupLabel">Special Announcement</h5>-->
<!--        <button type="button" class="close" data-dismiss="modal" aria-label="Close">-->
<!--          <span aria-hidden="true">&times;</span>-->
<!--        </button>-->
<!--      </div>-->
<!--          <div class="modal-body text-center">-->
<!--    <a href="https://dev.maprostho.com.my/agm2025.php" target="_blank">-->
<!--        <img src="https://fast.image.delivery/htmorag.jpg" class="img-fluid" alt="Popup Image">-->
<!--        <a href="https://dev.maprostho.com.my/agm2025.php" class="btn btn-primary mt-3" target="_blank">Learn More</a>-->
<!--        </div>-->
<!--    </div>-->
<!--  </div>-->
<!--</div>-->

<!-- jQuery (Required for Bootstrap's JavaScript plugins) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  $(document).ready(function() {
    // Show the modal popup after the page loads
    $("#imagePopup").modal("show");
  });
</script>
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="img/logo3.svg" alt="" width="90px" height="auto">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <hr>
                        <a class="nav-link" href="about.php"><b>About Us</b></a>
                        <hr>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="ecom.php"><b>Executive Committee</b></a>
                        <hr>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="news.php"><b>Latest Events</b></a>
                        <hr>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="events.php"><b>Past Events</b></a>
                        <hr>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php"><b>Contact</b></a>
                        <hr>
                    </li>
                </ul>
                <div class="mt-2">

                    <?php
                    // Check if the user is already logged in, if yes then redirect him to dashboard page
                    if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
                    ?>
                        <div class="dropdown">
                            <a class="btn btn-dark dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <?php echo $_SESSION['email']; ?>
                            </a>

                            <div class="dropdown-menu" aria-labelledby="dropdownMenuLink">
                                <?php
                                if ($admin === true) {
                                    echo '<a class="dropdown-item" href="admin/dashboard.php">Administration</a>';
                                }
                                ?>
                                <a class="dropdown-item" href="admin/index.php">My Profile</a>
                                <a class="dropdown-item" href="auth/logout.php" style="color: red;">Log-Out</a>
                            </div>
                        </div>
                    <?php
                    } else {
                    ?>
                        <a href="auth/login.php" class="btn btn-info btn-block">Sign-in</a>
                        -<a href="auth/2register.php" class="btn btn-dark btn-block">Register</a>-
						<!--<a href="auth/forgotpassword.php" class="btn btn-success btn-block">Renew Today</a>-->
                    <?php
                    }
                    ?>
                </div>
            </div>
        </div>
    </nav>
    <div class="hero-landing">
        <div class="container">
            <h5>"Your Journey to Prosthodontic Excellence Begins Here"</h5>
            <p style="font-size:45px;font-weight:bold"><a style="color: turquoise">M</a>alaysian <a style="color: turquoise">
A</a>ssociation <a style="color: turquoise">for<sup></sup></a><br> <a style="color: turquoise">P</a>rosthodontics</p>

            <a href="#more" class="btn btn-success mr-5">More Info&nbsp;&nbsp;<i class="fas fa-chevron-right"></i></a>
            <div id="more"></div>
        </div>
    </div>
    <div class="section1">
        <br>
        <div class="container">
            <div class="row">
                <div class="col-sm-4" style="text-align: center;">
                    <div class="card m-2">
                        <div class="card-body">
                            <i class="fas fa-building fa-3x mb-3"></i><br>
                            <h5 class="mb-3"><b>About MAP</b></h5>
                            <p class="mb-2">Also known as Persatuan Prostodontik Malaysia.
                            </p><br>
                            <a href="about.php" class="btn btn-outline-dark">More Info</a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4" style="text-align: center;">
                    <div class="card m-2">
                        <div class="card-body">
                            <i class="fas fa-user-md fa-3x mb-3"></i><br>
                            <h5 class="mb-3"><b>Our Objectives</b></h5>
                            <p class="mb-2">Promote and advance prosthodontics as a specialized field in Dentistry, preserving its identity and maintaining high ethical standards. Disseminate knowledge, support research, and encourage the study and practice of prosthodontics.
                            </p><br>
                            <a href="about.php#objective" class="btn btn-outline-dark">More Info</a>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4" style="text-align: center;">
                    <div class="card m-2">
                        <div class="card-body">
                            <i class="fas fa-file-alt fa-3x mb-3"></i><br>
                            <h5 class="mb-3"><b>Join Us</b></h5>
                            <p class="mb-2">Discover the dynamic and challenging industry through the eyes of prosthodontics dentistry and we encourage a passion for innovation
                            </p><br>
                            <!---<a href="#join" class="btn btn-outline-dark">Register Now</a>--->
							<a href="auth/2register.php" class="btn btn-outline-dark">Register</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <br>
    </div>
    <div class="section2">
        <br>
        <div class="container">
            <div class="row">
                <div class="col-sm-6">
                    <a href="news.php" style="text-decoration: none;">
                        <div class="card m-2">
                            <div class="card-body news p-5">
                                <h4 class="txt-shadow">Latest <b style="color:yellow">Events</b></h4>
                                <hr style="width: 70px;background-color:#ffffff;margin-left:0">
                                <h3 class="txt-shadow"><b><?php echo $titlenews ?></b></h3>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-sm-6">
                    <a href="events.php" style="text-decoration: none;">
                        <div class="card m-2">
                            <div class="card-body events p-5">
                                <h4 class="txt-shadow">Past <b style="color:yellow">Events</b></h4>
                                <hr style="width: 70px;background-color:#ffffff;margin-left:0">
                                <h3 class="txt-shadow"><b><?php echo $titleevent ?></b></h3>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
        <br>
    </div>
    <div class="section3">
        <br><br>
        <div class="container">
            <h3 class="mb-4" id="join"><b>Join Our Community</b></h3>
            <p class="mb-4">
                Joining the MAP as a Community member is a great introduction to the quickly evolving and specialized field Prosthodontics dentistry.
                Membership gives you the opportunity to expand your professional development with practice of Prosthodontics dentistry among dental practitioners in Malaysia.
            </p>
            <div class="row">
                <div class="col-sm-4">
                    <div class="card border-0 shadow m-2">
                        <h5 class="card-header border-0">Students Members</h5>
                    <div class="card-body">
                        <h5 class="card-title" style="font-size:30px"><b>MYR 30</b> / yr</h5>
                        <b>No entrance fee</b><br><br>
                        <h3> </h3><br>
                        <!--<p class="card-text mb-4">Students members shall comprise of full-time undergraduate or postgraduate students of a recognized institution.</p><br><br>-->
                        <a href="auth/2register.php?type=student" class="btn btn-success btn-block" style="height: 50px;padding-top:11px;">Sign-up now</a>
                    </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow m-2">
                        <h5 class="card-header border-0">Ordinary Members</h5>
                    <div class="card-body">
                        <h5 class="card-title" style="font-size:30px"><b>MYR 80</b> / yr</h5><br>
                        <!--<b>Entrance Fee :</b>-->
                        <!--<h3>RM 80.00</h3><br>-->
                        <!--<p class="card-text mb-4">Ordinary members comprise of qualified dental surgeons practising in Malaysia
                        </p><br><br><br>-->
                        <a href="auth/2register.php?type=ordinary" class="btn btn-success btn-block" style="height: 50px;padding-top:11px">Sign-up now MYR 160</a>
                        <p><small>*Inclusive of entrance fees (RM 80.00) and a 1-year subscription.</small></p>
                    </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card border-0 shadow m-2">
                        <h5 class="card-header border-0">Associate Members</h5>
                    <div class="card-body">
                        <h5 class="card-title" style="font-size:30px"><b>MYR 80</b> / yr</h5><br>
                        <!--<b>Entrance Fee :</b>-->
                        <!--<h3>RM 80.00</h3><br>-->
                        <!--<p class="card-text mb-4">Associate members shall be those practising in the dental allied profession, who are interested in prosthodontics
                            but do not fulfil the requirements as ordinary members
                        </p>-->
                        <a href="auth/2register.php?type=associate" class="btn btn-success btn-block" style="height: 50px;padding-top:11px">Sign-up now MYR 160</a>
                        <p><small>*Inclusive of entrance fees (RM 80.00) and a 1-year subscription.</small></p>
                    </div>
                    </div>
                </div>
            </div>
        </div>
        <br><br>
    </div>
    <div class="section4">
        <br><br>
        <div class="container">
            <center>
                <img src="img/logo.png" alt="" height="60px" width="auto">
                <h5>Malaysian Association of Prosthodontics Dentistry</h5><br>
                <a href="mailto:maprostho@gmail.com" class="socmed-head m-4"><i class="fas fa-envelope fa-3x"></i></a>
                <a href="https://www.facebook.com/malaysianProsthodonticsdentistry/" class="m-4"><i class="fab fa-facebook-square fa-3x socmed-head"></i></a>
				<a href="https://www.instagram.com/maprostho/" class="m-4"><i class="fab fa-instagram fa-3x socmed-head"></i></a>
                
            </center>
        </div>
        <br><br>
    </div>
    </div>
    <div class="footer">
        <div class="container">
            <br>
            <p style="font-size: 14px;">© Copyright <?php echo date('Y') ?>. Malaysian Association for Prosthodontics . All rights reserved.</p>
            <br>
        </div>
    </div>
    <script>
        var w = window.innerWidth;
        if (w >= 800) {
            window.location = "index.php";
        }
    </script>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ho+j7jyWK8fNQe+A12Hb8AhRq26LrZ/JpcUGGOn+Y7RsweNrtN/tE3MoK7ZeZDyx" crossorigin="anonymous"></script>
</body>

</html>