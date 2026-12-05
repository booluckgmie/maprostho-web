<?php
// success.php

session_start();
require 'db_config.php';
require 'email_function.php';

if (isset($_SESSION['registration_data'])) {
    $registration_data = $_SESSION['registration_data'];
    $supporting_document_path = $registration_data['supporting_document'] ?? null;
    
    // Add debug logging
    error_log("Retrieved from session - supporting_document: " . $supporting_document_path);

    $stmt = $conn2->prepare("INSERT INTO registrations 
        (title, full_name, nric_passport, email, phone_mobile, institution, attendance_category, addpractise, mdc_registration, 
        participant2_name, participant2_email, participant3_name, participant3_email, amount, status, supporting_document) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Paid', ?)");

    $stmt->bind_param(
        "sssssssssssssds",
        $registration_data['title'],
        $registration_data['full_name'],
        $registration_data['nric_passport'],
        $registration_data['email'],
        $registration_data['phone_mobile'],
        $registration_data['institution'],
        $registration_data['attendance_category'],
        $registration_data['addpractise'],
        $registration_data['mdc_registration'],
        $registration_data['participant2_name'],
        $registration_data['participant2_email'],
        $registration_data['participant3_name'],
        $registration_data['participant3_email'],
        $registration_data['amount'],
        $supporting_document_path
    );

    if ($stmt->execute()) {
        $registration_id = $stmt->insert_id;

        $email_body = "<p>Dear {$registration_data['full_name']},</p>
                        <p>Great news! Your payment for the <strong>15th MAP Scientific Conference and Annual General Meeting 2025</strong> ({$registration_data['attendance_category']}) has been successfully processed.</p>
                        <p>Thank you for registering—we truly appreciate your participation and can't wait to welcome you!</p>
                        <p>Looking forward to seeing you at the event!</p><br>
                        <p>Best regards,<br><strong>MAP Organizing Committee</strong></p>";

        sendEmail(
            $registration_data['email'],
            "You're In! 15th MAP Scientific Conference and Annual General Meeting 2025 Registration Confirmed",
            $email_body
        );

        unset($_SESSION['registration_data']);
        // echo "Registration successful!";
    } else {
        die("Database error: " . $stmt->error);
    }

    $stmt->close();
    $conn2->close();
} else {
    die("Invalid registration process.");
}


// Extract additional parameters from the URL
$billplz_id = isset($_GET['billplz']['id']) ? htmlspecialchars($_GET['billplz']['id']) : '';
$billplz_paid = isset($_GET['billplz']['paid']) ? htmlspecialchars($_GET['billplz']['paid']) : '';
$billplz_paid_at = isset($_GET['billplz']['paid_at']) ? htmlspecialchars($_GET['billplz']['paid_at']) : '';
$billplz_signature = isset($_GET['billplz']['x_signature']) ? htmlspecialchars($_GET['billplz']['x_signature']) : '';

// Optional: Log or process the additional parameters as necessary
// You can store them in the database or use them for further processing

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
        .success-card {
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
    <div class="success-card">
        <div class="text-success mb-4" style="font-size: 70px;">✓</div>
        <h1 class="mb-4">Payment Successful!</h1>
        <p class="lead">Thank you, <?php echo htmlspecialchars($registration_data['full_name']); ?>!</p>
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
</body>
</html>
<?php $conn2->close();?>