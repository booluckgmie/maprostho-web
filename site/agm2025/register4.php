<?php
// register2.php

session_start();
require 'billplz.php';
require 'db_config.php';
require 'email_function.php';

// URL for the API
$url = "https://api.bnm.gov.my/public/exchange-rate/";
$options = [
    "http" => [
        "header" => "Accept: application/vnd.BNM.API.v1+json"
    ]
];
$context = stream_context_create($options);
// IMPORTANT: Correcting file_decode to file_get_contents if that's what you intended
$response = file_get_contents($url, false, $context);
$payload = json_decode($response, true);

// Find USD buying rate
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
$supporting_document_path = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize inputs
    $fields = [
        'title', 'full_name', 'nric_passport', 'email', 'phone_mobile',
        'institution', 'attendance_category', 'addpractise', 'mdc_registration',
        'participant2_name', 'participant2_email', 'participant3_name', 'participant3_email',
        'meal_preference',
        'special_dietary_requirements',
        'amount'
    ];
    $data = [];
    foreach ($fields as $field) {
        // Apply htmlspecialchars and trim to all fields initially
        $data[$field] = htmlspecialchars(trim($_POST[$field] ?? ''));
    }

    // Apply specific filters for emails and amount, *without* affecting meal preferences
    $data['email'] = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $data['participant2_email'] = filter_var($_POST['participant2_email'] ?? '', FILTER_SANITIZE_EMAIL);
    $data['participant3_email'] = filter_var($_POST['participant3_email'] ?? '', FILTER_SANITIZE_EMAIL);

    // Ensure no redundant or incorrect filtering for meal_preference and special_dietary_requirements
    // The htmlspecialchars(trim()) from the initial loop is already sufficient.
    // If you need more specific cleaning for these, consider strip_tags, but don't re-assign over the existing $data[$field].

    $data['amount'] = filter_var($_POST['amount'] ?? 0, FILTER_VALIDATE_FLOAT);

    // Validate required fields
    $errors = [];
    if (empty($data['full_name'])) $errors[] = "Full name is required";
    if (empty($data['email'])) $errors[] = "Email is required";
    if (empty($data['phone_mobile'])) $errors[] = "Phone number is required";
    if (empty($data['attendance_category'])) $errors[] = "Attendance category is required";
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (!preg_match("/^[0-9\s\-\(\)]+$/", $data['phone_mobile'])) $errors[] = "Invalid phone number format";

    // Validate meal preference
    if (empty($data['meal_preference'])) $errors[] = "Meal preference is required";
    if ($data['meal_preference'] === 'Special Dietary Requirements' && empty($data['special_dietary_requirements'])) {
        $errors[] = "Please state your special dietary requirements.";
    }


    if (!empty($errors)) {
        echo "<script>alert('" . implode("\\n", array_map('addslashes', $errors)) . "'); window.history.back();</script>";
        exit();
    }


    // Check if email exists in DB
    $sql = "SELECT id FROM registrations WHERE email = ?";
    if ($stmt = mysqli_prepare($conn2, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $data['email']);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                echo "<script>alert('This email is already taken.'); window.history.back();</script>";
                exit();
            }
        }
        mysqli_stmt_close($stmt);
    }

    // File upload handling
    if (isset($_FILES['supporting_document']) && $_FILES['supporting_document']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $filename = basename($_FILES["supporting_document"]["name"]);
        $target_file = $upload_dir . uniqid() . "_" . $filename;
        if (move_uploaded_file($_FILES["supporting_document"]["tmp_name"], $target_file)) {
            $supporting_document_path = $target_file;
        } else {
            error_log("Failed to move uploaded file");
            header("Location: index.php?error=Error uploading file.");
            exit();
        }
    } elseif (isset($_FILES['supporting_document']) && $_FILES['supporting_document']['error'] != UPLOAD_ERR_NO_FILE) {
        error_log("File upload error: " . $_FILES['supporting_document']['error']);
        header("Location: index.php?error=File upload error.");
        exit();
    }

    // Amount validation
    if (!$data['amount'] || $data['amount'] <= 0) {
        header("Location: index.php?error=Invalid amount");
        exit();
    }

    // Prepare registration data
    $registrationData = array_merge($data, [
        'created_at' => date('Y-m-d H:i:s'),
        'supporting_document' => $supporting_document_path
    ]);

    $_SESSION['registration_data'] = $registrationData;

    // --- Add a debug log here to see the session data before saving to JSON ---
    error_log("SESSION Data before JSON save: " . print_r($_SESSION['registration_data'], true));
    // ---

    // Save to JSON file
    $jsonFile = 'submissions.json';
    $existingData = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
    $existingData[] = $registrationData;
    if (file_put_contents($jsonFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        error_log('Registration data saved to JSON.');
    } else {
        error_log('Failed to save registration data to JSON.');
    }

    try {
        // Prepare Billplz payment
        $billplz = new Billplz("REDACTED");
        // $billplz = new Billplz("REDACTED");
        $payment_data = [
            'collection_id' => 'ulyzafyw',
            // 'collection_id' => '8sa9c_ev',
            'email' => $data['email'],
            'name' => $data['full_name'],
            'amount' => (int)($data['amount'] * 100),
            'description' => "Registration Fee for 15th MAP Scientific Conference and Annual General Meeting 2025 - " . $data['attendance_category'],
            'callback_url' => 'https://dev.maprostho.com.my/agm2025/callback.php',
            'redirect_url' => 'https://dev.maprostho.com.my/agm2025/success.php',
            'reference_1_label' => 'Registration ID',
            'reference_1' => uniqid('MAP25-')
        ];

        error_log('Billplz Payment Request: ' . json_encode($payment_data));
        list($header, $body) = $billplz->toArray($billplz->createBill($payment_data));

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
    <link rel="icon" type="image/svg" href="../img/logo3.svg" />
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
                <form action="register4.php" method="POST" enctype="multipart/form-data" onsubmit="showProgress()">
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
                            <select class="form-select" name="attendance_category" required onchange="updateAmount();toggleGroupFields();">
                                <option value="">Select an option</option>
                                <optgroup label="MAP Membership">
                                    <option value="MAP member" data-price="450">RM450 MAP Member</option>
                                    <option value="Group of 3 MAP" data-price="1200">RM1200 Group of 3 MAP</option>
                                </optgroup>
                                <optgroup label="Non-MAP Membership">
                                    <option value="Non MAP member" data-price="550">RM550 Non MAP member</option>
                                    <option value="Group NDOP/GAPs" data-price="1200">RM1200 for group of 3 NDOP/GAPs</option>
                                    <option value="Group Students" data-price="1200">RM1200 for group of 3 students</option>
                                    <option value="International delegate" data-price="<?php echo htmlspecialchars($formattedConvertedAmount); ?>">USD150 International Delegate</option>
                                </optgroup>
                                <optgroup label="Onsite Registration">
                                    <option value="Onsite" data-price="550">RM550 Onsite Registration</option>
                                    <option value="International delegate" data-price="<?php echo htmlspecialchars($formattedConvertedAmount); ?>">USD150 International Delegate (Onsite)</option>
                                    <option value="Sample" data-price="1">Sample</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Meal Preference*</label>
                            <!-- CORRECTED: Added proper ID and onchange event -->
                            <select class="form-select" name="meal_preference" id="meal_preference" required onchange="toggleDietaryRequirements()">
                                <option value="">Select an option</option>
                                <option value="Vegetarian">Vegetarian</option>
                                <option value="Non-Vegetarian">Non-Vegetarian</option>
                                <option value="Special Dietary Requirements">Special Dietary Requirements</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Special Dietary Requirements Row -->
                    <div class="row" id="special-dietary-requirements-row" style="display: none;">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Please state your special dietary requirements*</label>
                            <input type="text" class="form-control" name="special_dietary_requirements" id="special_dietary_requirements">
                        </div>
                    </div>

                    <div class="row"> <div class="col-md-6 mb-3">
                            <br><input type="checkbox" required>
                            <label>I agree to the <a href="#">terms and privacy policy</a>*</label>
                        </div>
                    </div> <div class="row" id="upload-documents" style="display: none;">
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
                    <div class="form-group">
                        <div class="alert alert-info" id="amountToPay">Amount to Pay: RM 0.00</div>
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
                label.innerText = "Upload Student Cards*";
                hint.innerText = "All student ID cards must be compiled and uploaded as a single file. (PDF/WORD)";
            } else if (category === "Group NDOP/GAPs") {
                uploadRow.style.display = "block";
                fileInput.required = true;
                label.innerHTML = 'Upload <a href="https://docs.google.com/document/d/1MGqnSeDMtW4WeyGR2gkxrJXXay_BRTHK/edit?usp=sharing&ouid=117912235025079774476&rtpof=true&sd=true" target="_blank" rel="noopener noreferrer">Letter of Employment</a>*';
                hint.innerHTML = 'All <a href="https://docs.google.com/document/d/1MGqnSeDMtW4WeyGR2gkxrJXXay_BRTHK/edit?usp=sharing&ouid=117912235025079774476&rtpof=true&sd=true" target="_blank" rel="noopener noreferrer">employment verification letters</a>* for NDOP/GAPs must be compiled and uploaded as a single file. (PDF/WORD)';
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
        
        // FIXED: Function to toggle special dietary requirements field
        function toggleDietaryRequirements() {
            // CORRECTED: Use the correct selector for the meal preference dropdown
            const mealPreferenceSelect = document.querySelector('select[name="meal_preference"]');
            const specialDietaryRow = document.getElementById('special-dietary-requirements-row');
            const specialDietaryInput = document.getElementById('special_dietary_requirements');
        
            if (mealPreferenceSelect && mealPreferenceSelect.value === 'Special Dietary Requirements') {
                specialDietaryRow.style.display = 'block';
                specialDietaryInput.required = true;
            } else {
                specialDietaryRow.style.display = 'none';
                specialDietaryInput.required = false;
                specialDietaryInput.value = ''; // Clear the input if not selected
            }
        }
        
        // Call functions on page load to set the initial state
        document.addEventListener('DOMContentLoaded', function() {
            updateAmount();
            toggleGroupFields();
            toggleDietaryRequirements(); // Call on load to set initial state
        });
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <!-- Membership Promo Modal -->
<div class="modal fade" id="memberPromoModal" tabindex="-1" aria-labelledby="memberPromoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content shadow-lg">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="memberPromoLabel">Save on Your Registration!</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <p style="font-size: 1.1rem;">
          Register as a <strong>MAP member</strong> today and pay only 
          <span class="text-success fw-bold">RM450</span> for the upcoming AGM Conference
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

<!-- Script to show modal on page load -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('memberPromoModal');
    const bsModal = new bootstrap.Modal(modalEl); // Bootstrap 5 modal instance
    bsModal.show(); // Show modal on load

    modalEl.addEventListener('shown.bs.modal', function () {
      modalEl.querySelector('.btn-close')?.focus();
    });
  });
</script>



</body>
</html>