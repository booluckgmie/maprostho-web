<?php
// Start session for user tracking and form submissions
session_start();

// Load environment variables (if using dotenv)
require_once __DIR__ . '/includes/config.php';

// Database connection
$conn = new mysqli(DB_SERVER_2, DB_USERNAME_2, DB_PASSWORD_2, DB_NAME_2);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to sanitize user inputs
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Process registration form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $organization = sanitize_input($_POST['organization']);
    $phone = sanitize_input($_POST['phone']);
    $membership_type = sanitize_input($_POST['membership_type']);
    
    $stmt = $conn->prepare("INSERT INTO registrations (name, email, organization, phone, membership_type, registration_date) 
                        VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("sssss", $name, $email, $organization, $phone, $membership_type);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Registration successful! You will receive a confirmation email shortly.";
    } else {
        $_SESSION['error'] = "Error: " . $stmt->error;
    }
    $stmt->close();
        
    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = "Registration successful! You will receive a confirmation email shortly.";
    } else {
        $_SESSION['error'] = "Error: " . $sql . "<br>" . $conn->error;
    }
}


// Get latest announcements
$sql = "SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5";
$announcements = $conn->query($sql);

// Get latest news items
$sql = "SELECT * FROM news ORDER BY published_date DESC LIMIT 3";
$news_items = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>15th MAP Scientific Conference and Annual General Meeting 2025</title>
    <link rel="icon" type="image/svg" href="../img/logo3.svg" />
    <title>15th MAP Scientific Conference and Annual General Meeting 2025</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0047AB;
            --secondary-color: #6c757d;
            --highlight-color: #FF8C00;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            line-height: 1.6;
            color: var(--dark-color);
            background-color: #f5f5f5;
        }
        
        .navbar {
            background-color: var(--primary-color);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            color: white !important;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
        }
        
        .nav-link:hover {
            color: white !important;
        }
        
        .hero-section {
            background: linear-gradient(rgba(0, 71, 171, 0.8), rgba(0, 71, 171, 0.9)), url('https://fast.image.delivery/lccxthz.png');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 6rem 0;
            text-align: center;
        }
        
        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .hero-section p {
            font-size: 1.2rem;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .btn-primary {
            background-color: var(--highlight-color);
            border-color: var(--highlight-color);
            font-weight: 600;
            padding: 0.6rem 1.5rem;
        }
        
        .btn-primary:hover {
            background-color: #e67e00;
            border-color: #e67e00;
        }
        
        .section-title {
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: var(--highlight-color);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .announcement-ticker {
            background-color: var(--primary-color);
            color: white;
            padding: 10px 0;
            overflow: hidden;
        }
        
        .ticker-content {
            white-space: nowrap;
            animation: ticker 20s linear infinite;
            display: inline-block; /* Ensure proper alignment */
        }
        
        @keyframes ticker {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        
        .news-popup {
            position: fixed;
            bottom: 20px;
            right: 20px;
            max-width: 300px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            display: none;
        }
        
        .news-popup-header {
            background-color: var(--highlight-color);
            color: white;
            padding: 10px 15px;
            border-radius: 10px 10px 0 0;
            display: flex;
            justify-content: space-between;
        }
        
        .news-popup-body {
            padding: 15px;
        }
        
        .close-popup {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
        }
        
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 3rem 0;
        }
        
        .tab-content {
            padding: 30px;
            background-color: white;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .nav-tabs .nav-link {
            color: var(--secondary-color);
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            font-weight: 700;
        }
        
        .countdown-timer {
            display: flex;
            justify-content: center;
            margin: 2rem 0;
        }
        
        .countdown-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 0 15px;
        }
        
        .countdown-number {
            font-size: 2.2rem;
            font-weight: 600;
            background-color: var(--primary-color);
            color: white;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .countdown-label {
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--light-color);
        }
        
        .speaker-card {
            text-align: center;
        }
        
        .speaker-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            border: 5px solid var(--light-color);
        }
        
        .schedule-item {
            padding: 15px;
            border-left: 3px solid var(--primary-color);
            margin-bottom: 15px;
            background-color: var(--light-color);
        }
        
        .schedule-time {
            font-weight: 700;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#home">MAP 2025</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#home">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#about">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#guidelines">Abstract Submission</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#program">Program</a>
                    <!--<a class="nav-link" href="https://api.hostize.com/files/mK5GJeQf0x/download/file.pdf" target="_blank">Program</a>-->
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#speakers">Speakers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#contact">Contact</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
    // Close the mobile navigation menu when a link is clicked
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse) || new bootstrap.Collapse(navbarCollapse);
                bsCollapse.hide();
            }
        });
    });
</script>
    <!-- Announcement Ticker -->
    <div class="announcement-ticker">
        <div class="container">
            <div class="ticker-content">
                <?php if ($announcements && $announcements->num_rows > 0): ?>
                    <?php while($row = $announcements->fetch_assoc()): ?>
                        <span class="ticker-item me-5"><i class="fas fa-bullhorn me-2"></i> <?php echo $row['content']; ?></span>
                    <?php endwhile; ?>
                <?php else: ?>
                    <span class="ticker-item me-5"><i class="fas fa-bullhorn me-2"></i> Abstract submission deadline : 5th June 2025!</span>
                    <span class="ticker-item me-5"><i class="fas fa-bullhorn me-2"></i> Notification of accepted abstract: 16th June 2025</span>
                    <!--<span class="ticker-item me-5"><i class="fas fa-bullhorn me-2"></i> Keynote speaker announcement: Prof. Jane Smith from Oxford University</span>-->
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <h1>From Basic to Brilliance</h1>
            <h3 class="mb-4">15th Malaysian Association for Prosthodontics Scientific Conference and Annual General Meeting 2025</h3>
            <p class="mb-4">July 4-5, 2025 | Courtyard by Marriott Kuala Lumpur South</p>
            <div class="countdown-timer">
                <div class="countdown-item">
                    <div class="countdown-number" id="days">00</div>
                    <div class="countdown-label">Days</div>
                </div>
                <div class="countdown-item">
                    <div class="countdown-number" id="hours">00</div>
                    <div class="countdown-label">Hours</div>
                </div>
                <div class="countdown-item">
                    <div class="countdown-number" id="minutes">00</div>
                    <div class="countdown-label">Minutes</div>
                </div>
                <div class="countdown-item">
                    <div class="countdown-number" id="seconds">00</div>                   
                    <div class="countdown-label">Seconds</div>
                </div>
            </div>
            <div>
                <!--<a href="../agm2025/register2.php" class="btn btn-primary btn-lg me-3">Register Now</a>-->
                <!--<a href="../agm2025/register2.php" class="btn btn-primary btn-lg me-3">Register Now</a>-->
                <a href="https://docs.google.com/forms/d/e/1FAIpQLSe0roEYMrY11nzcN-goUvYo0sM08fDu36g1DAK1OxwJjCjDSA/viewform" class="btn btn-danger btn-lg me-3">Submit Abstract</a>
                <a href="https://dev.maprostho.com.my/img/conference-brochure_19052025.pdf" target="_blank" class="btn btn-warning btn-lg me-3">Conference Poster</a>
            </div>
            
        </div>
    </section>

    <!-- About the Event -->
    <section id="about" class="py-5">
        <div class="container">
         <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-6">
                    <h2 class="section-title">About the Event</h2>
                    <p>The Malaysian Association for Prosthodontics (MAP) is proud to present its 15th Scientific Conference and Annual General Meeting. This prestigious event brings together our esteemed members and  professionals from various sectors to share knowledge, network, and collaborate on advancing professional standards and practices in Prosthodontics and beyond.</p>
                    <p>This year's theme, "From Basic to Brilliance," focuses on updating professionals with fundamentals and advance updates to thrive in an increasingly complex global landscape through innovative approaches, collaborative efforts, and forward-thinking strategies.</p>
                    <div class="mt-4">
                        <h4>Key Highlights:</h4>
                        <ul>
                            <li>Expert keynote presentations on various prosthodontic related topics.</li>
                            <li>Online Scientific competition including showcase of research findings ,case presentation and review reports.</li>
                            <li>Networking opportunities with professionals across various sectors.</li>
                            <li>Presentation of annual awards for Best students in Prosthodontics from the dental schools in Malaysia.</li>
                            <li>Exhibition showcasing innovative solutions and services from industry.</li>
                            <li>Interactive booth demonstration and professional development sessions.</li>
                            <li>Annual General Meeting for MAP members including the new council election session.</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h3>Event Details</h3>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-calendar-alt me-2 text-primary"></i>
                                    <strong>Dates:</strong> July 4-5, 2025
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                                    <strong>Venue:</strong> Courtyard by Marriott Kuala Lumpur South, Kuala Lumpur, Malaysia
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-users me-2 text-primary"></i>
                                    <strong>Participants:</strong> Over 500 professionals from across Malaysia and Southeast Asia
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-globe me-2 text-primary"></i>
                                    <strong>Language:</strong> English
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-clock me-2 text-primary"></i>
                                    <strong>Abstract Submission Deadline:</strong> June 5, 2025
                                </li>
                                <!--<li class="list-group-item">-->
                                <!--    <i class="fas fa-money-bill-wave me-2 text-primary"></i>-->
                                <!--    <strong>Early Bird Registration:</strong> Until March 30, 2025-->
                                <!--</li>-->
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <section class="bg-light py-5 text-center">
  <div class="container">
    <h2 class="mb-4 fw-bold">🧭 Plan Ahead for AGM MAP 2025!</h2>
    <p class="lead text-muted mb-4">
      Secure your stay and don't miss our exclusive pre-conference workshop.
    </p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="https://www.marriott.com/event-reservations/reservation-link.mi?id=1742365509886&key=GRP&guestreslink2=true&app=resvlink" target="_blank" class="btn btn-primary btn-lg">
        🏨 Book Your Hotel
      </a>
      <a href="https://dev.maprostho.com.my/img/conference-brochure_19052025.pdf" target="_blank" class="btn btn-outline-success btn-lg">
        View Pre-Conference Workshop
      </a>
    </div>
  </div>
</section>

    <!-- Submit Abstract & Guidelines Tabs -->
    <section id="guidelines" class="py-5">
        <div class="container">
            <h2 class="section-title text-center">Abstract Submission</h2>
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <!-- Card for Submission Guidelines -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4 class="mb-0">Submission Guidelines</h4>
                        </div>
                        <div class="card-body">
                            <h5>Important Dates</h5>
                            <ul>
                                <li><strong>Abstract Submission Opening:</strong> February 24, 2025</li>
                                <li><strong>Abstract Submission Deadline:</strong> June 5, 2025</li>
                                <li><strong>Acceptance Notification:</strong> June 16, 2025</li>
                                <li><strong>Competition Day (online):</strong> July 4, 2025</li>
                                <li><strong>Conference Day:</strong> July 5, 2025</li>
                            </ul>
    
                            <h5>Abstract Format</h5>
                            <p>All abstracts must adhere to the following format:</p>
                            <ul>
                                <li><strong>Language:</strong> All abstracts must be written in English.</li>
                                <li><strong>Review Process:</strong> Submitted abstracts will be reviewed based on the provided format and guidelines. Any necessary revisions will be returned to the authors for correction.</li>
                                <li><strong>File Format:</strong> Please submit your abstract in Microsoft Word format.</li>
                                <li><strong>Font and Formatting:</strong> Use Arial font, size 12, with justified text and single spacing.</li>
                                <li><strong>Abstract Length:</strong> The abstract should be a maximum of 300 words.</li>
                                <li><strong>Structure:</strong> Organize your abstract into the following sections (without explicitly labeling the subsections): Introduction/Aim of Study, Methodology, Results, and Conclusion.</li>
                                <li><strong>Abstract Template:</strong> As example below :-</li>
                                <center><img src="https://fast.image.delivery/pkslgkl.png" alt="abtemplate" class="img-fluid" style="width: 100%; height: auto;"></center>
                            </ul>
    
                            <h5>Submission Policies and Publication</h5>
                            <ul>
                                <li>1.	Open for all undergraduate students, postgraduate students, practising dentist and specialists (both private and government facilities).</li>
                                <li>2.	Accepted paper: Original articles, Case report/case series, Review</li>
                                <li>3.	Only ONE presenter allowed for each paper, co-authors are allowed for the paper.</li>
                                <li>4.	All presenters must register as delegates for the 15th MAP Scientific Conference and Annual General Meeting 2025. </li>
                                <li>5.	Please complete the google form for scientific competition registration and upload your abstract in word doc into the google form.</li>
                                <li>6.	All the abstracts will be published in the programme book.  </li>
                            </ul>
    
                            <p>For any questions regarding abstract submission, please contact <a href="mailto:scientific.competition.map@gmail.com">scientific.competition.map@gmail.com</a>.</p>
                        </div>
                    </div>
            </div>
        </div>
    </section>

    <!-- Registration Form -->
    <section id="register" class="py-5">
        <div class="container">
            <h2 class="section-title text-center">Registration</h2>
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <div class="card mt-4">
                        <div class="card-header">
                            <h4 class="mb-0">Registration Fees</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Registration Type</th>
                                            <th>Regular Rate</th>
                                            <th>Onsite</th>
                                            <th>What's Included</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>MAP Member</td>
                                            <td>RM 450</td>
                                            <td rowspan="5">RM 550</td>
                                            <td rowspan="6">
                                                <ul class="mb-0">
                                                    <li>Access to all scientific sessions</li>
                                                    <li>Conference materials</li>
                                                    <li>Certificate of attendance</li>
                                                    <li>Coffee breaks and lunches</li>
                                                </ul>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Group of 3 MAP*</td>
                                            <td>RM 1200</td>
                                        </tr>
                                        <tr>
                                            <td>Non-Member</td>
                                            <td>RM 550</td>
                                        </tr>
                                        <tr>
                                            <td>Group of 3 NDOP/GAPs</td>
                                            <td>RM 1200</td>
                                        </tr>
                                        <tr>
                                            <td>Group of 3 Students</td>
                                            <td>RM 1200</td>
                                        </tr>
                                        <tr>
                                            <td>International Delegate</td>
                                            <td>USD 150</td>
                                            <td>USD 150</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p class="mt-3"><strong>Note: *</strong> Group of three MAP members who participate in scientific competition</p>
                            <!--<p class="mt-3"><strong>Payment Methods:</strong> All payments can be made via credit card, bank transfer, or online payment systems. Payment details will be provided in the registration confirmation email.</p>-->
                            <!--<p><strong>Cancellation Policy:</strong> Cancellations received before ##, 2025 will receive a 70% refund. No refunds will be given for cancellations after this date.</p>-->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Program Section -->
    <section id="program" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Tentative Programme</h2>
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    <ul class="nav nav-tabs" id="programTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button 
                                class="nav-link active" 
                                id="day1-tab" 
                                data-bs-toggle="tab" 
                                data-bs-target="#day1" 
                                type="button" 
                                role="tab" 
                                style="background-color: #0047AB; color: white;"
                            >
                                Day 1 (July 4, 2025)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button 
                                class="nav-link" 
                                id="day2-tab" 
                                data-bs-toggle="tab" 
                                data-bs-target="#day2" 
                                type="button" 
                                role="tab" 
                                style="background-color: green; color: white;"
                            >
                                Day 2 (July 5, 2025)
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="programTabsContent">
                         
                        <div class="tab-pane fade show active" id="day1" role="tabpanel">
                            <h4 class="mb-4">Day 1 (Online Competition) </h4>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">08:00</div>
                                <h5>Registration</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">08:30</div>
                                <h5>Opening remarks by Chairperson</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">08:45</div>
                                <h5>Scientific Competition-Oral Presentation (Original research & Review)</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">10:15</div>
                                <h5>Break</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">10:45</div>
                                <h5>Scientific Competition-Oral Presentation (Original research & Review)</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">12:00</div>
                                <h5>Photography session/ Break</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">14:30</div>
                                <h5>Scientific Competition-Oral (Case report/case series)</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">16:45</div>
                                <h5>Session wrap-up</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">17:00</div>
                                <h5>End of Day 1</h5>
                            </div>
                            
                        </div>
                        
                          
                        <div class="tab-pane fade" id="day2" role="tabpanel">
                            <h4 class="mb-4">Day 2 (Main Conference)</h4>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">08:00</div>
                                <h5>Registration</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">08:30</div>
                                <h5>Welcoming speech by the President of MAP</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">08:45 - 10:15</div>
                                <h5>Lecture 1: The Realm of Zirconia Veneer and Bonding</h5>
                                <p>Speaker: Dr Oon Take Yeoh</p>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">10:15</div>
                                <h5>Coffee break</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">10:45 - 12:15</div>
                                <h5>Lecture 2: Harmonizing Simplicity, Function, and Aesthetics: Innovative Applications of Contemporary Composites</h5>
                                <p>Speaker: Dr Joan Lim Zhi Yian</p>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">12:15</div>
                                <h5>Group photo session</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">12:30</div>
                                <h5>Netwroking & Booth Demo Session</h5>
                                <h5>MAP Annual General Meeting (For MAP members only)</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">13:00</div>
                                <h5>Lunch break</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">14:00 - 16:15</div>
                                <h5>Lecture 3 : Myths and Facts in Dental Whitening</h5>
                                <p>Speaker : Dr Marcio Maia</p>

                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">16:15</div>
                                <h5>Lucky draw session</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">16:30</div>
                                <h5>Closing ceremony</h5>
                            </div>
                            
                            <div class="schedule-item">
                                <div class="schedule-time">17:30</div>
                                <h5>End of Day 2</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Keynote Speakers -->
    <section id="speakers" class="py-5">
        <div class="container">
            <h2 class="section-title text-center">Invited Speakers  <a href="https://dev.maprostho.com.my/img/speakerlist_19052025.pdf" class="btn btn-warning btn-lg me-3" target="_blank">Speakers Details</a></h2>  
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card speaker-card">
                        <div class="card-body">
                            <img src="https://fast.image.delivery/szhfpfx.png" alt="DR OON TAKE YEOH" class="speaker-image">
                            <h4>DR OON TAKE YEOH</h4>
                            <p class="text-primary"BDS(Mal), DCD (Prosthodontics), (Prosthodontics),<br> 
                            MRACDS (Pros) (Australia), (Prosthodontics)</p>
                            <p>The realm of zirconia veneer and bonding.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card speaker-card">
                        <div class="card-body">
                            <img src="https://fast.image.delivery/kkzvfdu.png" alt="DR LIM ZHI YIN, JOAN" class="speaker-image">
                            <h4>DR LIM ZHI YIN, JOAN</h4>
                            <p class="text-primary">BDS(Mal), MFDS RCS(Edin),<br> 
                            Cert. in Advanced Restorative and Esthetic Dentistry (UCLA)</p>
                            <p>Harmonizing Simplicity, Function, and Aesthetics: Innovative Applications of Contemporary Composites.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card speaker-card">
                        <div class="card-body">
                            <img src="https://fast.image.delivery/dfnwcao.png" alt="DR MARCIO MAI" class="speaker-image">
                            <h4>DR MARCIO MAIA</h4>
                            <p class="text-primary">BDS (Brazil), MDSc (Endodontics) (Brazil), MDSc (Oral Implantology) (Brazil), MBA (Healthcare Management) (Australia</p>
                            <p>Myths and facts in dental whitening.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <!--<p>More speakers to be announced soon. Check back for updates!</p>-->
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <!--<section id="contact" class="py-5 bg-light">-->
    <!--    <div class="container">-->
    <!--        <h2 class="section-title text-center">Contact Us</h2>-->
    <!--        <div class="row justify-content-center">-->
    <!--            <div class="col-lg-12">-->
    <!--                <div class="card">-->
    <!--                    <div class="card-body">-->
    <!--                        <div class="row">-->
    <!--                            <div class="col-md-6 mb-4 mb-md-0">-->
    <!--                                <h4>Get in Touch</h4>-->
    <!--                                <p>If you have any questions about the 15th MAP Annual General Meeting, please don't hesitate to contact us.</p>-->
                                    
    <!--                                <ul class="list-unstyled">-->
    <!--                                    <li class="mb-2">-->
    <!--                                        <i class="fas fa-map-marker-alt me-2 text-primary"></i> Malaysian Association for Prosthodontics<br>-->
    <!--                                        <span class="ms-4">123 Jalan Profesional</span><br>-->
    <!--                                        <span class="ms-4">50088 Kuala Lumpur, Malaysia</span>-->
    <!--                                    </li>-->
    <!--                                    <li class="mb-2">-->
    <!--                                        <i class="fas fa-phone me-2 text-primary"></i> +60 3-1234 5678-->
    <!--                                    </li>-->
    <!--                                    <li class="mb-2">-->
    <!--                                        <i class="fas fa-envelope me-2 text-primary"></i> info@mapagm2025.org-->
    <!--                                    </li>-->
    <!--                                </ul>-->
                                    
    <!--                                <h5 class="mt-4">Follow Us</h5>-->
    <!--                                <div class="social-links">-->
    <!--                                    <a href="#" class="btn btn-outline-primary me-2"><i class="fab fa-facebook-f"></i></a>-->
    <!--                                    <a href="#" class="btn btn-outline-primary me-2"><i class="fab fa-twitter"></i></a>-->
    <!--                                    <a href="#" class="btn btn-outline-primary me-2"><i class="fab fa-linkedin-in"></i></a>-->
    <!--                                    <a href="#" class="btn btn-outline-primary"><i class="fab fa-instagram"></i></a>-->
    <!--                                </div>-->
    <!--                            </div>-->
    <!--                            <div class="col-md-6">-->
    <!--                                <img src="https://fast.image.delivery/eicymre.jpg" alt="promo" class="img-fluid" style="width: 80%; height: auto;">-->
    <!--                            </div>-->
    <!--                        </div>-->
    <!--                    </div>-->
    <!--                </div>-->
    <!--            </div>-->
    <!--        </div>-->
    <!--    </div>-->
    <!--</section>-->

    <!-- Footer -->
    <footer class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h4>MAP 2025</h4>
                    <p>The Malaysian Association for Prosthodontics (MAP) Annual General Meeting is the premier event for professional development and networking in Malaysia.</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h4>Quick Links</h4>
                    <ul class="list-unstyled">
                        <li><a href="#home" class="text-white">Home</a></li>
                        <li><a href="#about" class="text-white">About</a></li>
                        <li><a href="#program" class="text-white">Program</a></li>
                        <li><a href="#speakers" class="text-white">Speakers</a></li>
                        <li><a href="#contact" class="text-white">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h4>Subscribe to Updates</h4>
                    <p>Join our mailing list for latest updates.</p>
                    <form class="mb-3">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Email Address" aria-label="Email Address">
                            <button class="btn btn-primary" type="submit">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
            <hr class="mt-4 mb-4 bg-light">
            <div class="row">
                <div class="col-md-6 mb-3 mb-md-0">
                    <p class="mb-0">&copy; 2025 Malaysian Association for Prosthodontics. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-white me-3">Privacy Policy</a>
                    <a href="#" class="text-white">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>


    <!-- News Popup  recent announcement -->
    <div class="news-popup" id="newsPopup">
        <div class="news-popup-header">
            <h5 class="mb-0">Latest News</h5>
            <button class="close-popup" onclick="closePopup()"><i class="fas fa-times"></i></button>
        </div>
        <div class="news-popup-body">
            <?php if ($news_items && $news_items->num_rows > 0): ?>
                <?php $news = $news_items->fetch_assoc(); ?>
                <h6><?php echo $news['title']; ?></h6>
                <p><?php echo $news['content']; ?></p>
                <small class="text-muted"><?php echo date('F j, Y', strtotime($news['published_date'])); ?></small>
            <?php else: ?>
                <h6>MOST ANTICIPATED SCIENTIFIC CONFERENCE 2025!</h6>
                <p>SAVE THE DATE JULY 2025,<br> ARE YOU READY?</p>
                <small class="text-muted">March 1, 2025</small>
            <?php endif; ?>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Countdown Timer
        const eventDate = new Date('July 4, 2025 09:00:00').getTime();
        
        function updateCountdown() {
            const now = new Date().getTime();
            const distance = eventDate - now;
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            document.getElementById('days').innerHTML = days.toString().padStart(2, '0');
            document.getElementById('hours').innerHTML = hours.toString().padStart(2, '0');
            document.getElementById('minutes').innerHTML = minutes.toString().padStart(2, '0');
            document.getElementById('seconds').innerHTML = seconds.toString().padStart(2, '0');
        }
        
        setInterval(updateCountdown, 1000);
        updateCountdown();
        
        // News Popup
        function closePopup() {
            document.getElementById('newsPopup').style.display = 'none';
            
            // Set cookie to remember that user closed the popup
            document.cookie = "newsPopupClosed=true; expires=Fri, 31 Dec 2025 23:59:59 UTC; path=/; SameSite=Lax";
        }
        
        // Check if popup was previously closed
        function checkPopup() {
            if (document.cookie.indexOf('newsPopupClosed=true') === -1) {
                // Show popup after 5 seconds
                setTimeout(function() {
                    document.getElementById('newsPopup').style.display = 'block';
                }, 5000);
            }
        }
        
        window.onload = checkPopup;
    </script>
</body>
</html>