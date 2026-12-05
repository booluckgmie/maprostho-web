<?php
// success.php

session_start();
require_once "db_config.php";
require 'email_function.php';

// Check DB connection
if (!isset($conn3) || !$conn3) {
    error_log("Database connection not established.");
    die("Database connection not established.");
}

// Extract Billplz details safely
$billplz_id = $_GET['billplz']['id'] ?? '';
$billplz_paid = $_GET['billplz']['paid'] ?? '';
$billplz_paid_at = $_GET['billplz']['paid_at'] ?? '';
$billplz_signature = $_GET['billplz']['x_signature'] ?? '';

// Try to get registration data from session or fallback to DB using GET id
$registration_data = [];
$user_id = 0;

if (isset($_SESSION['registration_data'])) {
    $registration_data = $_SESSION['registration_data'];
    $user_id = intval($registration_data['id']);
} elseif (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    if ($user_id > 0) {
        $stmt = $conn3->prepare("SELECT id, name, email, type FROM user WHERE id=? LIMIT 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $registration_data = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

if (!empty($registration_data) && $user_id > 0) {
    // Update user status
    $stmt = $conn3->prepare("UPDATE user SET status='active', renewaldate=NOW() WHERE id=?");
    if (!$stmt) {
        error_log("Database error (update): " . $conn3->error);
        die("Database error (update). Please contact support.");
    }

    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        // Handle successful execution (e.g., send email, clear session, etc.)
        $email_body = "<p>Dear " . htmlspecialchars($registration_data['name']) . ",</p>
                       <p>Great news! Your payment for the MAP Membership + Renewal Fees - (" . htmlspecialchars($registration_data['type']) . ") has been successfully processed.</p>
                       <p>Thank you for registering—we truly appreciate your joining us!</p>
                       <p>Looking forward to seeing you at the event!</p><br>
                       <p>Best regards,<br><strong>MAP Committee</strong></p>";

        sendEmail($registration_data['email'], "Your Membership Renewal is Successful!", $email_body);

        // Clear session data
        unset($_SESSION['registration_data']);

        // Insert payment record if Billplz ID exists
        if (!empty($billplz_id)) {
            $receipt_img = 'https://www.billplz.com/bills/' . $billplz_id;
            $payment_desc = 'via billplz';

            $insert_stmt = $conn3->prepare("
                INSERT INTO payment (user_id, uploaded_date, receipt_img, approved, payment_desc)
                VALUES (?, NOW(), ?, 'approved', ?)
            ");
            if ($insert_stmt) {
                $insert_stmt->bind_param("iss", $user_id, $receipt_img, $payment_desc);
                if (!$insert_stmt->execute()) {
                    error_log("Database error (payment insert): " . $insert_stmt->error);
                    die("Database error (payment insert). Please contact support.");
                }
                $insert_stmt->close();
            } else {
                error_log("Database error (prepare insert): " . $conn3->error);
                die("Database error (prepare insert). Please contact support.");
            }
        }

        // ✅ Run approval script
        $_GET['approve_user_id'] = $user_id;
        include 'approve.php';

    } else {
        error_log("Failed to update user status: " . $stmt->error);
        die("Failed to update user status. Please contact support.");
    }

    $stmt->close();
} else {
    error_log("No user data found for renewal. Please contact support.");
    die("No user data found for renewal. Please contact support.");
}

$conn3->close();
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