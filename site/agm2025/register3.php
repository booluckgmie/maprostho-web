<?php
// register.php

session_start();
require 'billplz.php';
require 'db_config.php';
require 'email_function.php';

$apiUrl = 'https://api.exchangerate-api.com/v4/latest/USD';

// URL for the API
$url = "https://api.bnm.gov.my/public/exchange-rate/";

// Set headers
$options = [
    "http" => [
        "header" => "Accept: application/vnd.BNM.API.v1+json"
    ]
];

$context = stream_context_create($options);

// Send the request to the API
$response = file_get_contents($url, false, $context);

// Parse the response JSON
$payload = json_decode($response, true);

// Loop through the data list to find the USD currency
$buying_rate = null;
foreach ($payload['data'] as $item) {
    if ($item['currency_code'] === 'USD') {
        $buying_rate = $item['rate']['buying_rate'];
        break;
    }
}

$buying_rate = ($buying_rate !== "N/A" && $buying_rate !== "Error") ? (float)$buying_rate : 1.00;
$amountInUSD = 150;
$convertedAmount = is_numeric($buying_rate) ? $amountInUSD * $buying_rate : "N/A";
$formattedConvertedAmount = is_numeric($convertedAmount) ? number_format($convertedAmount, 2) : $convertedAmount;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $full_name = htmlspecialchars(trim($_POST['full_name'] ?? ''));
    $nric_passport = htmlspecialchars(trim($_POST['nric_passport'] ?? ''));
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone_mobile = htmlspecialchars(trim($_POST['phone_mobile'] ?? ''));
    $institution = htmlspecialchars(trim($_POST['institution'] ?? ''));
    $attendance_category = htmlspecialchars(trim($_POST['attendance_category'] ?? ''));
    $addpractise = htmlspecialchars(trim($_POST['addpractise'] ?? ''));
    $mdc_registration = htmlspecialchars(trim($_POST['mdc_registration'] ?? ''));
    $participant2_name = htmlspecialchars(trim($_POST['participant2_name'] ?? '')); 
    $participant2_email = filter_var($_POST['participant2_email'] ?? '', FILTER_SANITIZE_EMAIL);
    $participant3_name = htmlspecialchars(trim($_POST['participant3_name'] ?? '')); 
    $participant3_email = filter_var($_POST['participant3_email'] ?? '', FILTER_SANITIZE_EMAIL);
    $amount = filter_var($_POST['amount'] ?? 0, FILTER_VALIDATE_FLOAT);

    error_log("Amount received: " . $_POST['amount']);

    if (!$amount || $amount <= 0) {
        header("Location: index.php?error=Invalid amount");
        exit();
    }

    $errors = [];
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($phone_mobile)) $errors[] = "Phone number is required";
    if (empty($attendance_category)) $errors[] = "Attendance category is required";
    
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

    if (!empty($errors)) {
        header("Location: index.php?error=" . urlencode(implode("; ", $errors)));
        exit();
    }

    $registrationData = [
        'title' => $title,
        'full_name' => $full_name,
        'nric_passport' => $nric_passport,
        'email' => $email,
        'phone_mobile' => $phone_mobile,
        'institution' => $institution,
        'attendance_category' => $attendance_category,
        'addpractise' => $addpractise,
        'mdc_registration' => $mdc_registration,
        'participant2_name' => $participant2_name,
        'participant2_email' => $participant2_email,
        'participant3_name' => $participant3_name,
        'participant3_email' => $participant3_email,
        'amount' => $amount,
        'created_at' => date('Y-m-d H:i:s'),
        'supporting_document' => $supporting_document_path,
    ];

    // Store data in session
    $_SESSION['registration_data'] = $registrationData;

    // Save data to JSON file
    $jsonFile = 'submissions.json';
    if (file_exists($jsonFile)) {
        $existingData = json_decode(file_get_contents($jsonFile), true) ?? [];
    } else {
        $existingData = [];
    }
    
    $existingData[] = $registrationData;

    if (file_put_contents($jsonFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        error_log('Registration data saved to JSON.');
    } else {
        error_log('Failed to save registration data to JSON.');
    }

    try {
        // Prepare Billplz payment
        $billplz = new Billplz("REDACTED");
        $payment_data = [
            'collection_id' => 'ulyzafyw',
            'email' => $email,
            'name' => $full_name,
            'amount' => (int)($amount * 100),
            'description' => "Registration Fee for 15th MAP Scientific Conference and Annual General Meeting 2025 - " . $attendance_category,
            'callback_url' => 'https://dev.maprostho.com.my/agm2025/callback.php',
            'redirect_url' => 'https://dev.maprostho.com.my/agm2025/success.php',
            'reference_1_label' => 'Registration ID',
            'reference_1' => uniqid('MAP25-')
        ];

        error_log('Billplz Payment Request: ' . json_encode($payment_data));

        list($header, $body) = $billplz->toArray($billplz->createBill($payment_data));

        error_log('Billplz Response Header: ' . json_encode($header));
        error_log('Billplz Response Body: ' . json_encode($body));
        
        if (!empty($body['error'])) {
            error_log('Billplz Error: ' . json_encode($body['error']));
            throw new Exception(json_encode($body['error']));
        }

        if (!empty($body['url'])) {
            $_SESSION['billplz_id'] = $body['id'] ?? null;
            error_log("Billplz ID set: " . $_SESSION['billplz_id']); 
            header('Location: ' . $body['url']);
            exit();
        } else {
            throw new Exception("No payment URL returned");
        }
    } catch (Exception $e) {
        error_log('Billplz Payment Error: ' . $e->getMessage());
        header("Location: index.php?error=" . urlencode("Payment error: " . $e->getMessage()));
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
        <h3 class="fw-bold">15th MAP Scientific Conference and Annual General Meeting 2025</h3>
        <p class="text-muted">From Basic to Brilliance</p>
    </div>
    <section id="register">
        <div class="container">
            <div class="card">
                <div class="card-header text-center">
                    <h4 class="mb-0">Registration Form</h4>
                </div>
                <div class="card-body">
                    <form action="register3.php" method="POST" onsubmit="showProgress()">
                        <input type="hidden" name="amount" value="0" id="amount">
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
                                <select class="form-select" name="attendance_category" required onchange="updateAmount();toggleGroupFields();" >
                                    <option value="">Select an option</option>
                                    <optgroup label="MAP Membership">
                                        <option value="MAP member" data-price="450">RM450 MAP Member</option>
                                        <option value="Group of 3 MAP" data-price="1200">RM1200 Group of 3 MAP</option>
                                    </optgroup>
                                    <optgroup label="Non-MAP Membership">
                                        <option value="Non MAP member" data-price="550">RM550 Non MAP member</option>
                                        <option value="Group NDOP/GAPs" data-price="1200">RM1200 for group of three NDOP/GAPs</option>
                                        <option value="Group Students" data-price="1">RM1200 for group of three students</option>
                                        <option value="International delegate" data-price="<?php echo htmlspecialchars($formattedConvertedAmount); ?>">USD150 International Delegate</option>
                                    </optgroup>
                                    <optgroup label="Onsite Registration">
                                        <option value="Onsite" data-price="550">RM550 Onsite Registration</option>
                                        <option value="International delegate" data-price="<?php echo htmlspecialchars($formattedConvertedAmount); ?>">USD150 International Delegate (Onsite)</option>
                                    </optgroup>
                                </select>
                            </div>
                        <div class="col-md-6 mb-3">
                            <br><input type="checkbox" required>
                            <label>I agree to the <a href="#">terms and privacy policy</a>*</label>
                        </div>
                        </div>
                        <!-- ADD inside the <form> before the submit button -->
                        <div class="row" id="upload-documents" style="display: none;">
                            <div class="col-md-12 mb-3">
                                <label class="form-label" id="upload-label">Upload Required Document*</label>
                                <input type="file" class="form-control" name="supporting_document" id="supporting_document">
                                <small class="form-text text-muted" id="upload-hint">
                                    Please upload the required document for your selected category.
                                </small>
                            </div>
                        </div>
                        <div id="group-fields" style="display: block;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Participant 2 Name</label>
                                    <input type="text" class="form-control" name="participant2_name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Participant 2 Email</label>
                                    <input type="email" class="form-control" name="participant2_email">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Participant 3 Name</label>
                                    <input type="text" class="form-control" name="participant3_name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Participant 3 Email</label>
                                    <input type="email" class="form-control" name="participant3_email">
                                </div>
                            </div>
                        </div>
                        <!--<div id="amountToPay" class="mb-3">Amount to Pay: RM 0.00</div>-->
                        <!--<input type="hidden" name="amount" id="amountInput" value="<?php echo number_format($amount, 2, '.', ''); ?>">-->

                        <div class="form-group">
                            <div class="alert alert-info" id="amountToPay">Amount to Pay: RM 0.00</div>
                        </div>
                        
                        <!--<div class="mb-3 privacy-policy">-->
                        <!--    <label><a href="./exhangerateUSD.php">Current USD to MYR Exchange Rate</a>*</label>-->
                        <!--</div>-->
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
        let exchangeRate = <?php echo json_encode($buying_rate); ?>; // Ensure buying_rate is accessible

        function updateAmount() {
            const attendanceSelect = document.querySelector('select[name="attendance_category"]');
            const selectedOption = attendanceSelect.options[attendanceSelect.selectedIndex];
            let price = parseFloat(selectedOption.dataset.price) || 0;
    
            if (selectedOption.value === 'International delegate') {
                price = 150 * exchangeRate; // Correctly use exchangeRate
            }
    
            // Display the amount to the user
            const amountDisplay = document.getElementById('amountToPay');
            if (amountDisplay) {
                amountDisplay.textContent = `Amount to Pay: RM ${price.toFixed(2)}`;
            }
    
            // Update the hidden amount input for form submission
            document.querySelector('input[name="amount"]').value = price;
            console.log("Updated amount to: ", price); // Debugging log
        }

        function toggleGroupFields() {
            const category = document.querySelector('select[name="attendance_category"]').value;
        
            // Handle group participant fields
            const groupFields = document.getElementById('group-fields');
            if (category.includes('Group')) {
                groupFields.style.display = 'block';
            } else {
                groupFields.style.display = 'none';
            }
        
            // Handle upload document logic
            const uploadRow = document.getElementById('upload-documents');
            const fileInput = document.getElementById('supporting_document');
            const label = document.getElementById('upload-label');
            const hint = document.getElementById('upload-hint');
        
            if (category === "Group Students") {
                uploadRow.style.display = "block";
                fileInput.required = true;
                label.innerText = "Upload 3 Student Cards*";
                hint.innerText = "Students are required to upload a copy of their student cards.";
            } else if (category === "Group NDOP/GAPs") {
                uploadRow.style.display = "block";
                fileInput.required = true;
                label.innerText = "Upload 3 Letter of Employment*";
                hint.innerText = "Please upload a verifying letter of employment for NDOP/GAPs.";
            } else {
                uploadRow.style.display = "none";
                fileInput.required = false;
                fileInput.value = ""; // Reset file input
            }
        
            // Optional: Update amount if this logic exists
            if (typeof updateAmount === 'function') {
                updateAmount();
            }
        }

        // Call updateAmount() on page load to set the initial amount
        document.addEventListener('DOMContentLoaded', function() {
            updateAmount();
            toggleGroupFields();
        });
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <!-- Membership Promo Modal -->
<div class="modal fade" id="memberPromoModal" tabindex="-1" aria-labelledby="memberPromoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content shadow-lg">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="memberPromoLabel">ðŸŽ‰ Save on Your Registration!</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <p style="font-size: 1.1rem;">
          Register as a <strong>MAP member</strong> today and pay only 
          <span class="text-success fw-bold">RM450</span> for the upcoming AGM Conference”
          instead of the regular <span class="text-decoration-line-through text-danger">RM550</span>.
        </p>
        <p class="mt-3">Already a member? Proceed to registration.<br>Not a member yet? Join now and enjoy the perks!</p>
        <div class="d-flex justify-content-center gap-2 mt-4">
          <a href="https://dev.maprostho.com.my/auth/2register.php" class="btn btn-success">Become a Member</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const promoModal = new bootstrap.Modal(document.getElementById('memberPromoModal'));
    promoModal.show();
  });
</script>

</body>
</html>
