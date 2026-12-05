<?php
session_start(); // Initialize the session at the beginning
require_once "includes/config.php"; // Include config file
include('includes/header.php');

// Ensure user is logged in
$admin = false;
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    // Prepare a query to check if the user is an admin
    $sql = "SELECT 1 FROM roles WHERE user_id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $_SESSION["id"]);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $admin = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
    }
}

// Fetch latest news
$titlenews = 'No News Yet';
$sql = "SELECT title FROM posts WHERE category='news' ORDER BY timestamp DESC LIMIT 2";
if ($result = mysqli_query($link, $sql)) {
    if ($row = mysqli_fetch_assoc($result)) {
        $titlenews = htmlspecialchars($row["title"], ENT_QUOTES, 'UTF-8');
    }
    mysqli_free_result($result);
}

// Fetch latest events
$titleevent = 'No Events Yet';
$sql = "SELECT title FROM posts WHERE category='events' ORDER BY timestamp DESC LIMIT 3";
if ($result = mysqli_query($link, $sql)) {
    if ($row = mysqli_fetch_assoc($result)) {
        $titleevent = htmlspecialchars($row["title"], ENT_QUOTES, 'UTF-8');
    }
    mysqli_free_result($result);
}
?>

<!-- Modal -->
<!--<div class="modal fade" id="imagePopup" tabindex="-1" role="dialog" aria-labelledby="imagePopupLabel" aria-hidden="true">-->
<!--    <div class="modal-dialog modal-dialog-centered" role="document">-->
<!--        <div class="modal-content">-->
<!--            <div class="modal-header">-->
<!--                <h5 class="modal-title" id="imagePopupLabel">Special Announcement</h5>-->
<!--                <button type="button" class="close" data-dismiss="modal" aria-label="Close">-->
<!--                    <span aria-hidden="true">&times;</span>-->
<!--                </button>-->
<!--            </div>-->
<!--            <div class="modal-body text-center">-->
<!--                <a href="https://dev.maprostho.com.my/agm2025.php" target="_blank">-->
<!--                    <img src="https://fast.image.delivery/htmorag.jpg" class="img-fluid" alt="Popup Image">-->
<!--                </a>-->
<!--                <a href="https://dev.maprostho.com.my/agm2025.php" class="btn btn-primary mt-3" target="_blank">Learn More</a>-->
<!--            </div>-->
<!--        </div>-->
<!--    </div>-->
<!--</div>-->

<!-- jQuery and Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    $(document).ready(function () {
        $("#imagePopup").modal("show"); // Show the modal on page load
    });
</script>

<!-- Content Section -->
<div class="hero-landing">
    <h4>"Your Journey to Prosthodontic Excellence Begins Here"</h4>
    <p style="font-size:60px;font-weight:bold">
        <a style="color: turquoise">M</a>alaysian <a style="color: turquoise">A</a>ssociation for<br>
        <a style="color: turquoise">P</a>rosthodontics
    </p>
    <br>
    <a href="#more" class="btn btn-success btn-lg mr-5">More Info&nbsp;&nbsp;<i class="fas fa-chevron-right"></i></a>
    <div id="more"></div>
</div>

<div class="section1 pb-5 pt-5">
    <div class="row justify-content-sm-center" style="margin: 0;">
        <div class="col-sm-3 mr-5" style="text-align: center;">
            <i class="fas fa-building fa-3x mb-3"></i><br>
            <h5 class="mb-3"><b>About MAP</b></h5>
            <p class="mb-2">Also known as Persatuan Prostodontik Malaysia.</p><br>
            <a href="about.php" class="btn btn-outline-dark">More Info</a>
        </div>
        <div class="vl"></div>
        <div class="col-sm-3 mr-5 ml-5" style="text-align: center;">
            <i class="fas fa-user-md fa-3x mb-3"></i><br>
            <h5 class="mb-3"><b>Our Objectives</b></h5>
            <p class="mb-2">Promote and advance prosthodontics as a specialized field in Dentistry.</p><br>
            <a href="about.php#objective" class="btn btn-outline-dark">More Info</a>
        </div>
        <div class="vl"></div>
        <div class="col-sm-3 ml-5" style="text-align: center;">
            <i class="fas fa-file-alt fa-3x mb-3"></i><br>
            <h5 class="mb-3"><b>Join Us</b></h5>
            <p class="mb-2">Discover the dynamic and challenging industry through prosthodontics.</p><br>
            <a href="#join" class="btn btn-outline-dark">Register Now</a>
        </div>
    </div>
</div>

<!-- Sections -->
<div class="section2">
    <div class="container">
        <div class="row">
            <div class="col-sm-6">
                <a href="news.php" style="text-decoration: none;">
                    <div class="card mt-5 mb-5">
                        <div class="card-body news p-5">
                            <h4 class="txt-shadow">Latest <b style="color:yellow">News</b></h4>
                            <hr style="width: 70px;background-color:#ffffff;margin-left:0">
                            <h3 class="txt-shadow"><b><?php echo $titlenews; ?></b></h3>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6">
                <a href="events.php" style="text-decoration: none;">
                    <div class="card mt-5 mb-5">
                        <div class="card-body events p-5">
                            <h4 class="txt-shadow">Latest <b style="color:yellow">Events</b></h4>
                            <hr style="width: 70px;background-color:#ffffff;margin-left:0">
                            <h3 class="txt-shadow"><b><?php echo $titleevent; ?></b></h3>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<?php
mysqli_close($link); // Close the database connection
?>

<div class="section3 pt-5 pb-5">
    <div class="container">
        <h3 class="mb-4" id="join"><b>Join Our Community</b></h3>
        <p class="mb-5">
            Joining the MAP as a Community member is a great introduction to the quickly evolving and specialized field of prosthodontics.
        </p>
        <div class="row justify-content-sm-center">
            <div class="col-sm-3">
                <div class="card border-0 shadow">
                    <h5 class="card-header border-0">Students Members</h5>
                    <div class="card-body">
                        <h5 class="card-title" style="font-size:30px"><b>MYR 30</b> / yr</h5>
                        <b>No entrance fee</b><br><br>
                        <a href="auth/2register.php?type=student" class="btn btn-success btn-block" style="height: 50px;padding-top:11px;">Sign-up now</a>
                    </div>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="card border-0 shadow">
                    <h5 class="card-header border-0">Ordinary Members</h5>
                    <div class="card-body">
                        <h5 class="card-title" style="font-size:30px"><b>MYR 80</b> / yr</h5><br>
                        <a href="auth/2register.php?type=ordinary" class="btn btn-success btn-block" style="height: 50px;padding-top:11px">Sign-up now MYR 160</a>
                        <p><small>*Inclusive of entrance fees (RM 80.00) and a 1-year subscription.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="card border-0 shadow">
                    <h5 class="card-header border-0">Associate Members</h5>
                    <div class="card-body">
                        <h5 class="card-title" style="font-size:30px"><b>MYR 80</b> / yr</h5><br>
                        <a href="auth/2register.php?type=associate" class="btn btn-success btn-block" style="height: 50px;padding-top:11px">Sign-up now MYR 160</a>
                        <p><small>*Inclusive of entrance fees (RM 80.00) and a 1-year subscription.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="card border-0 shadow">
                    <h5 class="card-header border-0">Life Members </h5>
                    <div class="card-body">
                        <b>Entrance Fee :</b>
                        <h3>RM 880.00</h3><br>
                        <a href="auth/2register.php" class="btn btn-success btn-block" style="height: 50px;padding-top:11px">Sign-up now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var w = window.innerWidth;
    if (w <= 800) {
        window.location = "m.index.php";
    }
</script>

<?php include('includes/footer.php'); ?>