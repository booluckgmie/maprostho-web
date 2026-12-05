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
    $title = sanitize_input($_POST['title']);
    $full_name = sanitize_input($_POST['full_name']);
    $nric_passport = sanitize_input($_POST['nric_passport']);
    $email = sanitize_input($_POST['email']);
    $phone_mobile = sanitize_input($_POST['phone_mobile']);
    $phone_office = sanitize_input($_POST['phone_office']);
    $address_line1 = sanitize_input($_POST['address_line1']);
    $address_line2 = sanitize_input($_POST['address_line2']);
    $city = sanitize_input($_POST['city']);
    $state = sanitize_input($_POST['state']);
    $postal_code = sanitize_input($_POST['postal_code']);
    $institution = sanitize_input($_POST['institution']);
    $addpractise = sanitize_input($_POST['addpractise']);
    $mdc_registration = sanitize_input($_POST['mdc_registration']);
    $attendance_category = sanitize_input($_POST['attendance_category']);
    $food_preference = sanitize_input($_POST['food_preference']);

    // Insert data into the database
    $stmt = $conn->prepare("INSERT INTO registrations (
        title, full_name, nric_passport, email, phone_mobile, phone_office, address_line1, 
        address_line2, city, state, postal_code, institution, addpractise, mdc_registration, attendance_category, 
        food_preference, registration_date
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

    $stmt->bind_param(
        "ssssssssssssssss", 
        $title, $full_name, $nric_passport, $email, $phone_mobile, $phone_office, 
        $address_line1, $address_line2, $city, $state, $postal_code, $institution, $addpractise, 
        $mdc_registration, $attendance_category, $food_preference
    );

    if ($stmt->execute()) {

        //store data to session for payment
        $_SESSION['user_name'] = $full_name;
        $_SESSION['user_email'] = $email;
        $_SESSION['amount'] = $amount;
        $_SESSION['user_membership'] = $attendance_category;

        header("Location: billplz_payment.php"); // Redirect to billplz_payment.php
        exit(); // Important to stop further execution
    } else {
        $_SESSION['error'] = "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration | 15th MAP Scientific Meeting & AGM 2025</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background-color: #f4f7f9;
            font-family: 'Arial', sans-serif;
        }
        .container {
            max-width: 900px;
        }
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            background-color: #007bff;
            color: white;
            border-radius: 10px 10px 0 0;
        }
        .form-label {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .form-control, .form-select {
            border-radius: 5px;
        }
        .btn-primary {
            background-color: #007bff;
            border: none;
            border-radius: 5px;
            padding: 10px;
            font-size: 16px;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .alert {
            border-radius: 5px;
        }
        .privacy-policy {
            font-size: 14px;
        }
    </style>
</head>
<body>

    <div class="text-center py-4">
        <img src="https://dev.maprostho.com.my/img/logo3.svg" alt="MAP Logo" class="mb-2" style="max-width: 150px;">
        <h3 class="fw-bold">15th MAP Scientific Meeting & AGM 2025</h3>
        <p class="text-muted">From Basic to Brilliance</p>
    </div>

    <section id="register">
        <div class="container">
            <div class="card">
                <div class="card-header text-center">
                    <h4 class="mb-0">Registration Form</h4>
                </div>
                <div class="card-body">
                    
                    <?php if (isset($_SESSION['message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fa fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fa fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">

                        <input type="hidden" name="amount" value="450" id="amount"> <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id'] ?? 0; ?>"> <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Title*</label>
                                <input type="text" class="form-control" name="title" required placeholder="Dr, Mr, Ms, etc.">
                            </div>
                            <div class="col-md-9 mb-3">
                                <label class="form-label">Full Name*</label>
                                <input type="text" class="form-control" name="full_name" required placeholder="Enter full name">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NRIC or Passport No.*</label>
                                <input type="text" class="form-control" name="nric_passport" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email*</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone (Mobile)*</label>
                                <input type="tel" class="form-control" name="phone_mobile" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Institution*</label>
                                <select class="form-select" name="institution" required>
                                    <option value="">Select an option</option>
                                    <option value="Ministry of Health">Ministry of Health</option>
                                    <option value="University">University</option>
                                    <option value="Private Sector">Private Sector</option>
                                    <option value="Others">Others</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Address of practice</label>
                                <input type="text" class="form-control" name="addpractise">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">MDC Registration No. </label>
                                <input type="text" class="form-control" name="mdc_registration">
                                <span style="font-style: italic; font-size: 0.85em;">(For dentists practicing in Malaysia)</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Attendance Category*</label>
                            <select class="form-select" name="attendance_category" required onchange="updateAmount()">
                                <option value="">Select an option</option>
                                <optgroup label="MAP Membership">
                                    <option value="MAP member" data-price="450">RM450 MAP Member</option>
                                    <option value="Organizing Committee" data-price="0">Organizing Committee</option>
                                </optgroup>
                                <optgroup label="Non-MAP Membership">
                                    <option value="Non MAP member" data-price="550">RM550 Non MAP member</option>
                                    <option value="Group NDOP/GAPs" data-price="1200">RM1200 for group of three NDOP/GAPs</option>
                                    <option value="Group Students" data-price="1200">RM1200 for group of three students</option>
                                    <option value="International delegate" data-price="576">USD130** International Delegate - RM576.00</option>
                                </optgroup>
                                <optgroup label="Onsite Registration">
                                    <option value="Onsite" data-price="550">RM550 Onsite Registration</option>
                                </optgroup>
                            </select>
                            <span style="font-style: italic; font-size: 0.85em;">(Fixed rate at RM4.42**)</span>
                        </div>

                        <div class="mb-3 privacy-policy">
                            <input type="checkbox" required>
                            <label>I agree to the <a href="#">terms and privacy policy</a>*</label>
                        </div>

                        <div class="d-grid">
                            <button type="submit" name="register" class="btn btn-primary">Register Now</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </section>

    <script>
        function updateAmount() {
            var select = document.querySelector('select[name="attendance_category"]');
            var selectedOption = select.options[select.selectedIndex];
            var amountField = document.getElementById("amount");
            amountField.value = selectedOption.getAttribute('data-price');
        }
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
