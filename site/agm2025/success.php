<?php
// success.php

session_start();
require 'db_config.php';
require 'email_function.php';

// Add debug logging
error_log("Session check - registration_data exists: " . (isset($_SESSION['registration_data']) ? 'Yes' : 'No'));
if (isset($_SESSION['registration_data'])) {
    error_log("Session data: " . print_r($_SESSION['registration_data'], true));
}

if (isset($_SESSION['registration_data'])) {
    $registration_data = $_SESSION['registration_data'];
    
    // Debug: Log all registration data
    error_log("Full registration data: " . print_r($registration_data, true));
    
    // Validate and set default values for all required fields
    $title = $registration_data['title'] ?? '';
    $full_name = $registration_data['full_name'] ?? '';
    $nric_passport = $registration_data['nric_passport'] ?? '';
    $email = $registration_data['email'] ?? '';
    $phone_mobile = $registration_data['phone_mobile'] ?? '';
    $institution = $registration_data['institution'] ?? '';
    $attendance_category = $registration_data['attendance_category'] ?? '';
    $addpractise = $registration_data['addpractise'] ?? '';
    $mdc_registration = $registration_data['mdc_registration'] ?? '';
    $participant2_name = $registration_data['participant2_name'] ?? '';
    $participant2_email = $registration_data['participant2_email'] ?? '';
    $participant3_name = $registration_data['participant3_name'] ?? '';
    $participant3_email = $registration_data['participant3_email'] ?? '';
    $amount = $registration_data['amount'] ?? 0;
    $supporting_document_path = $registration_data['supporting_document'] ?? '';
    $meal_preference = $registration_data['meal_preference'] ?? '';
    $special_dietary_requirements = $registration_data['special_dietary_requirements'] ?? '';
    
    // Log individual values for debugging
    error_log("Values being inserted:");
    error_log("title: " . $title);
    error_log("full_name: " . $full_name);
    error_log("email: " . $email);
    error_log("amount: " . $amount);
    error_log("supporting_document: " . $supporting_document_path);
    
    // Check for required fields
    if (empty($full_name) || empty($email)) {
        error_log("Missing required fields - full_name: " . $full_name . ", email: " . $email);
        die("Missing required registration information.");
    }

    // Count placeholders: 18 total (17 ? + 1 'Paid')
    $stmt = $conn2->prepare("INSERT INTO registrations 
        (title, full_name, nric_passport, email, phone_mobile, institution, attendance_category, addpractise, mdc_registration, 
        participant2_name, participant2_email, participant3_name, participant3_email, amount, status, supporting_document, meal_preference, special_dietary_requirements) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Paid', ?, ?, ?)");

    // Debug: Count parameters
    error_log("Parameter count check:");
    error_log("Type string length: " . strlen("sssssssssssssdsss"));
    error_log("Variable count: 17");
    
    // 17 parameters (status is hardcoded as 'Paid')
    $stmt->bind_param(
        "sssssssssssssdsss", // 17 characters: s=string, d=double/decimal
        $title,                // 1
        $full_name,           // 2
        $nric_passport,       // 3
        $email,               // 4
        $phone_mobile,        // 5
        $institution,         // 6
        $attendance_category, // 7
        $addpractise,         // 8
        $mdc_registration,    // 9
        $participant2_name,   // 10
        $participant2_email,  // 11
        $participant3_name,   // 12
        $participant3_email,  // 13
        $amount,              // 14 (decimal)
        $supporting_document_path, // 15
        $meal_preference,     // 16
        $special_dietary_requirements // 17
    );

    if ($stmt->execute()) {
        $registration_id = $stmt->insert_id;

        $email_body = "<p>Dear {$full_name},</p>
                        <p>Great news! Your payment for the <strong>15th MAP Scientific Conference and Annual General Meeting 2025</strong> ({$attendance_category}) has been successfully processed.</p>
                        <p>Thank you for registering—we truly appreciate your participation and can't wait to welcome you!</p>
                        <p>Looking forward to seeing you at the event!</p><br>
                        <p>Best regards,<br><strong>MAP Organizing Committee</strong></p>";

        sendEmail(
            $email,
            "You're In! 15th MAP Scientific Conference and Annual General Meeting 2025 Registration Confirmed",
            $email_body
        );

        // Clear session data after successful processing
        unset($_SESSION['registration_data']);
        
        // Set success flag for display
        $success = true;
        $user_name = $full_name;
        
    } else {
        error_log("Database error: " . $stmt->error);
        die("Database error: " . $stmt->error);
    }

    $stmt->close();
    
} else {
    // More detailed error logging
    error_log("Invalid registration process - Session data missing");
    error_log("Available session keys: " . print_r(array_keys($_SESSION), true));
    
    // Instead of dying immediately, let's try to handle this gracefully
    $success = false;
    $error_message = "Registration session expired. Please try registering again.";
}

// Extract additional parameters from the URL
$billplz_id = isset($_GET['billplz']['id']) ? htmlspecialchars($_GET['billplz']['id']) : '';
$billplz_paid = isset($_GET['billplz']['paid']) ? htmlspecialchars($_GET['billplz']['paid']) : '';
$billplz_paid_at = isset($_GET['billplz']['paid_at']) ? htmlspecialchars($_GET['billplz']['paid_at']) : '';
$billplz_signature = isset($_GET['billplz']['x_signature']) ? htmlspecialchars($_GET['billplz']['x_signature']) : '';

// Close connection only once, at the end
$conn2->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Successful</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .success-card, .error-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <?php if (isset($success) && $success): ?>
        <div class="success-card">
            <div class="text-success mb-4" style="font-size: 70px;">✓</div>
            <h1 class="mb-4">Payment Successful!</h1>
            <p class="lead">Thank you, <?php echo htmlspecialchars($user_name); ?>!</p>
            <p>Your payment for the 15th MAP Scientific Conference and Annual General Meeting 2025 has been received.</p>
            <p>A confirmation email has been sent to your mailbox.</p>
            <div class="mt-4">
                <p>Redirecting in <span id="countdown">5</span> seconds...</p>
                <a href="../agm2025.php" class="btn btn-primary">Go to AGM 2025 Homepage</a>
            </div>
        </div>

        <script>
            let seconds = 5;
            const countdownElement = document.getElementById('countdown');
            const countdownInterval = setInterval(() => {
                seconds--;
                countdownElement.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(countdownInterval);
                    window.location.href = "../agm2025.php";
                }
            }, 1000);
        </script>
    <?php else: ?>
        <div class="error-card">
            <div class="text-danger mb-4" style="font-size: 70px;">✗</div>
            <h1 class="mb-4">Registration Error</h1>
            <p class="lead"><?php echo isset($error_message) ? htmlspecialchars($error_message) : 'An error occurred during registration.'; ?></p>
            <div class="mt-4">
                <a href="../agm2025.php" class="btn btn-primary">Return to Registration</a>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>