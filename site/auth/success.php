<?php
// success.php

session_start();
require_once "db_config.php";
require 'email_function.php';

// Check if database connection is set
if (!isset($conn) || !$conn) {
    die("Database connection not established.");
}

// Check if registration data is in session
if (isset($_SESSION['registration_data'])) {
    $registration_data = $_SESSION['registration_data'];

    // Insert registration data into the database
    $stmt = $conn->prepare("
        INSERT INTO user (
            email, password, created_at, img, title, name, sex, organization,
            ad_st1, ad_st2, postcode, city, state, mtel, otel, fax,
            cert1, uni1, grad1, cert2, uni2, grad2,
            joindate, renewaldate, status, mdc_no, ic, practice, type
        ) VALUES (
            ?, ?, NOW(), ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, 
            ?, NOW(), 'active', ?, ?, ?, ?
        )
    ");
    
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    
    // Bind exactly 27 variables
    $stmt->bind_param(
        "ssssssssssssssssssssssssss",
        $registration_data['email'],
        $registration_data['password'],
        $registration_data['img'],
        $registration_data['title'],
        $registration_data['name'],
        $registration_data['sex'],
        $registration_data['organization'],
        $registration_data['ad_st1'],
        $registration_data['ad_st2'],
        $registration_data['postcode'],
        $registration_data['city'],
        $registration_data['state'],
        $registration_data['mtel'],
        $registration_data['otel'],
        $registration_data['fax'],
        $registration_data['cert1'],
        $registration_data['uni1'],
        $registration_data['grad1'],
        $registration_data['cert2'],
        $registration_data['uni2'],
        $registration_data['grad2'],
        $registration_data['joindate'],
        $registration_data['mdc_no'],
        $registration_data['ic'],
        $registration_data['practice'],
        $registration_data['type']
    );

    if ($stmt->execute()) {
        // Handle successful execution (e.g., send email, clear session, etc.)
        $email_body = "<p>Dear {$registration_data['name']},</p>
                       <p>Great news! Your payment for the MAP Membership + Renewal Fees - ({$registration_data['type']}) has been successfully processed.</p>
                       <p>Thank you for registering—we truly appreciate your joining us!</p>
                       <p>Looking forward to seeing you at the event!</p><br>
                       <p>Best regards,<br><strong>MAP Committee</strong></p>";

        sendEmail($registration_data['email'], "Your Membership Registration and Payment is Successful!", $email_body);

        // Clear registration data from session
        unset($_SESSION['registration_data']);

        // Insert new payment record
        $billplz_id = isset($_GET['billplz']['id']) ? htmlspecialchars($_GET['billplz']['id']) : '';
        $payment_desc = 'via billplz';
        
        if ($billplz_id) {
            $insert_payment_stmt = $conn->prepare("
                INSERT INTO payment (user_id, uploaded_date, receipt_img, approved, payment_desc)
                VALUES (?, NOW(), ?, 'approved', ?)
            ");
            if ($insert_payment_stmt) {
                // Assuming you have the user ID from the last insert
                $user_id = $conn->insert_id; // Get the last inserted user ID
                $receipt_img = 'https://www.billplz.com/bills/' . $billplz_id; // Full Billplz link

                $insert_payment_stmt->bind_param("iss", $user_id, $receipt_img, $payment_desc);
                if (!$insert_payment_stmt->execute()) {
                    die("Database error on payment insert: " . $insert_payment_stmt->error);
                }
                $insert_payment_stmt->close();
            } else {
                die("Database error: " . $conn->error);
            }
        }
    } else {
        // Handle database insertion error
        die("Database error: " . $stmt->error);
    }
    $stmt->close();
} else {
    // Handle case where registration data is not set
    die("Invalid registration process.");
}

// Extract additional parameters from the URL
$billplz_id = isset($_GET['billplz']['id']) ? htmlspecialchars($_GET['billplz']['id']) : '';
$billplz_paid = isset($_GET['billplz']['paid']) ? htmlspecialchars($_GET['billplz']['paid']) : '';
$billplz_paid_at = isset($_GET['billplz']['paid_at']) ? htmlspecialchars($_GET['billplz']['paid_at']) : '';
$billplz_signature = isset($_GET['billplz']['x_signature']) ? htmlspecialchars($_GET['billplz']['x_signature']) : '';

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
            margin: 0;
        }
        .success-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
        .countdown-text {
            margin-top: 20px;
            font-size: 0.95rem;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-card mx-auto">
            <h1>Payment Successful!</h1>
            <p>Membership - <strong><?php echo htmlspecialchars($registration_data['type']); ?></strong></p>
            <p>Thank you for your registration, <strong><?php echo htmlspecialchars($registration_data['name']); ?></strong>.</p>
            <p>Your payment has been successfully processed.</p>
            <p>A confirmation email has been sent to your mailbox.</p>
            <a href="../index.php" class="btn btn-primary mt-3">Back to Homepage</a>
            <div class="countdown-text">
                Redirecting in <span id="countdown">5</span> seconds...
            </div>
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
                window.location.href = "../index.php";
            }
        }, 1000);
    </script>
</body>
</html>

<?php $conn->close(); ?>