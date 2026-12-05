<?php
// Initialize the session
session_start();

// Include config file
require_once "includes/config.php";

$admin = false;

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    // Securely check roles
    $sql = "SELECT user_id FROM roles WHERE user_id = ? LIMIT 1";
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "s", $_SESSION["id"]);
        
        // Execute the prepared statement
        mysqli_stmt_execute($stmt);
        
        // Store result
        mysqli_stmt_store_result($stmt);
        $admin = mysqli_stmt_num_rows($stmt) === 1;
        
        // Close statement
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Malaysian Association for Prosthodontics</title>
    <link rel="icon" type="image/svg" href="../img/logo3.svg" />
    <link rel="stylesheet" href="css/style.css">
    <!--<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/css/bootstrap.min.css" integrity="sha384-TX8t27EcRE3e/ihU7zmQxVncDAy5uIKz4rEkgIXeMed4M0jlfIDPvg6uqKI2xXr2" crossorigin="anonymous">-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" integrity="sha512-+4zCK9k+qNFUR5X+cKL9EIR+ZOhtIloNl9GIKS57V1MyNsYpYcUrUeQc9vNfzsWfV28IaLL3i96P9sdNyeRssA==" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="img/logo3.svg" alt="" width="100px" height="auto">
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav mr-auto">
                <?php
                $curPageName = substr($_SERVER["SCRIPT_NAME"], strrpos($_SERVER["SCRIPT_NAME"], "/") + 1);
                ?>
                <li class="nav-item <?php if ($curPageName == 'index.php') echo 'active'; ?>">
                    <a class="nav-link" href="index.php">Home</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php if ($curPageName == '#') echo 'active'; ?>" href="#" id="navbarDropdownAbout" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        About
                    </a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdownAbout">
                        <a class="dropdown-item" href="about.php">Presidents Message</a>
                        <a class="dropdown-item" href="ecom.php">Exec. Council</a>
                    </div>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php if ($curPageName == '#') echo 'active'; ?>" href="#" id="navbarDropdownMembership" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        Membership
                    </a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdownMembership">
                        <a class="dropdown-item" href="https://dev.maprostho.com.my/archieve/wp-content/uploads/2015/10/MAP-CONSTITUTION-update-231019-mobile.pdf">Constitution 2018</a>
                        <a class="dropdown-item" href="requirements.php">Requirements</a>
                        <a class="dropdown-item" href="auth/2register.php">Join us</a>
                        <a class="dropdown-item" href="auth/login.php">Member Login</a>
                    </div>
                </li>
                <li class="nav-item <?php if ($curPageName == 'news.php') echo 'active'; ?>">
                    <a class="nav-link" href="news.php">Events</a>
                </li>
                <!--<li class="nav-item <?php if ($curPageName == 'events.php') echo 'active'; ?>">-->
                <!--    <a class="nav-link" href="events.php">Past Events</a>-->
                </li>
                <li class="nav-item <?php if ($curPageName == 'gallery.php') echo 'active'; ?>">
                    <a class="nav-link" href="https://www.reabr.com/b/8187418638032194">Gallery</a>
                </li>
                <li class="nav-item <?php if ($curPageName == 'https://maad.com.my/jsc2026.html') echo 'active'; ?>">
                    <a class="nav-link" href="https://maad.com.my/jsc2026.html">JSC 2026 <span class="badge bg-danger ms-1" style="font-size: 0.65em; vertical-align: middle;">NEW</span>
    </a>
                </li>
                <!--<li class="nav-item dropdown">-->
                <!--    <a class="nav-link dropdown-toggle <?php if ($curPageName == '#') echo 'active'; ?>" href="#" id="navbarDropdownLinks" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">-->
                <!--        Links-->
                <!--    </a>-->
                <!--    <div class="dropdown-menu" aria-labelledby="navbarDropdownLinks">-->
                <!--        <a class="dropdown-item" href="https://www.facebook.com/aaprostho/">AAP</a>-->
                <!--        <a class="dropdown-item" href="https://web.mda.org.my/">MDA</a>-->
                <!--    </div>-->
                <!--</li>-->
                <li class="nav-item <?php if ($curPageName == 'contact.php') echo 'active'; ?>">
                    <a class="nav-link" href="contact.php">Connect</a>
                </li>
            </ul>
        </div>


                <div class="ml-auto">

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
                                <a class="dropdown-item" href="admin/changepass.php">Change Password</a>
                                <a class="dropdown-item" href="auth/logout.php" style="color: red;">Log-Out</a>
                            </div>
                        </div>
                    <?php
                    } else {
                    ?>
                        <a href="auth/2register.php" class="btn btn-warning ml-4"></i>Join us</a>
                        <a href="auth/login.php" class="btn btn-info ml-4" style="text-decoration: none;color:#f7f7f7"><i class="fas fa-sign-in-alt"></i>&nbsp;&nbsp;Member Login</a>

                    <?php
                    }
                    ?>
                </div>
            </div>
        </div>
    </nav>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

</body>

<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-#"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-#');
</script>