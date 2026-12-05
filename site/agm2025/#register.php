<?php
// register.php

session_start(); // Start the session
require 'billplz.php';
require 'db_config.php';
require 'email_function.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title']));
    $full_name = htmlspecialchars(trim($_POST['full_name']));
    $nric_passport = htmlspecialchars(trim($_POST['nric_passport']));
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $phone_mobile = htmlspecialchars(trim($_POST['phone_mobile']));
    $institution = htmlspecialchars(trim($_POST['institution']));
    $attendance_category = htmlspecialchars(trim($_POST['attendance_category']));
    $addpractise = htmlspecialchars(trim($_POST['addpractise'])); // Retrieve address of practice
    $mdc_registration = htmlspecialchars(trim($_POST['mdc_registration'])); // Retrieve MDC registration number
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: index.php?error=Invalid email format");
        exit();
    }

    // Validate phone number (example: basic validation)
    if (!preg_match("/^\d{10}$/", $phone_mobile)) {
        header("Location: index.php?error=Invalid phone number format");
        exit();
    }

    // Prepare Billplz payment
    $billplz = new Billplz("REDACTED");
    $data = [
        'collection_id' => 'ulyzafyw',
        'email' => $email,
        'name' => $full_name,
        'amount' => $amount * 100,
        'description' => "Registration Fee for 15th MAP Scientific Meeting & AGM 2025 - " . $attendance_category,
        'callback_url' => 'https://dev.maprostho.com.my/agm2025/callback.php',
        'redirect_url' => 'https://dev.maprostho.com.my/agm2025/success.php'
    ];

    list($header, $body) = $billplz->toArray($billplz->createBill($data));

    if (!empty($body['url'])) {
        // Store registration data in session
        $_SESSION['registration_data'] = [
            'title' => $title,
            'full_name' => $full_name,
            'nric_passport' => $nric_passport,
            'email' => $email,
            'phone_mobile' => $phone_mobile,
            'institution' => $institution,
            'attendance_category' => $attendance_category,
            'addpractise' => $addpractise,
            'mdc_registration' => $mdc_registration,
            'amount' => $amount,
        ];

        header('Location: ' . $body['url']);
        exit();
    } else {
        header("Location: index.php?error=" . urlencode("Error creating payment: " . $body['message']));
        exit();
    }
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
        .progress-container {
            width: 100%;
            background-color: #f3f3f3;
            border-radius: 5px;
            display: none;
            margin-top: 15px;
        }
        .progress-bar {
            width: 0%;
            height: 20px;
            background-color: #4CAF50;
            text-align: center;
            line-height: 20px;
            color: white;
            border-radius: 5px;
            transition: width 0.4s ease-in-out;
        }
    </style>
    <script>
        function showProgress() {
            document.getElementById("register-btn").disabled = true;
            document.getElementById("progress-container").style.display = "block";
            let progressBar = document.getElementById("progress-bar");
            let width = 1;
            let interval = setInterval(() => {
                if (width >= 100) {
                    clearInterval(interval);
                } else {
                    width += 10;
                    progressBar.style.width = width + "%";
                    progressBar.innerHTML = width + "%";
                }
            }, 500);
        }
    </script>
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
                <form action="register.php" method="POST" onsubmit="showProgress()">
                    <input type="hidden" name="amount" value="450" id="amount">
                    <div class="row">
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
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Attendance Category*</label>
                            <select class="form-select" name="attendance_category" required onchange="updateAmount()">
                                <option value="">Select an option</option>
                                <optgroup label="MAP Membership">
                                    <option value="MAP member" data-price="1">RM1 MAP Member</option>
                                    <option value="Group of 3 MAP" data-price="1200" id="groupMapOption" style="display: none;">RM1200 Group of 3 MAP (Acceptance Code Required)</option>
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
                        <div class="col-md-6 mb-3">
                            <label for="voucherCode" class="form-label">Acceptance Code (if applicable)</label>
                            <input type="text" class="form-control" id="voucherCode" name="voucherCode" oninput="checkVoucher()">
                        </div>
                    </div>
                    <div class="mb-3 privacy-policy">
                        <input type="checkbox" required>
                        <label>I agree to the <a href="#">terms and privacy policy</a>*</label>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="register" class="btn btn-primary" id="register-btn">Register Now</button>
                    </div>
                </form>
                <div class="progress-container" id="progress-container">
                    <div class="progress-bar" id="progress-bar">0%</div>
                </div>
            </div>
        </div>
    </div>
</section>
    <script>
    function checkVoucher() {
        const voucherCode = document.getElementById('voucherCode').value;
        const groupMapOption = document.getElementById('groupMapOption');
        const attendanceSelect = document.querySelector('select[name="attendance_category"]');
    
        if (voucherCode === "ID0123") {
            groupMapOption.style.display = "block";
        } else {
            groupMapOption.style.display = "none";
            // Reset selected option if it was the group option and voucher is invalid
            if (attendanceSelect.value === "Group of 3 MAP") {
                attendanceSelect.value = ""; // Reset to default or first valid option
                updateAmount(); // Update the amount based on the reset value
            }
        }
    }
    
    function updateAmount() {
        const attendanceSelect = document.querySelector('select[name="attendance_category"]');
        const selectedOption = attendanceSelect.options[attendanceSelect.selectedIndex];
        const price = parseFloat(selectedOption.dataset.price) || 0;
    
        // You can add logic here to display the amount if needed.
        // For example, you might update a hidden input or display it on the page.
        document.querySelector('input[name="amount"]').value = price; // Make sure you have an amount input.
    
    }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
