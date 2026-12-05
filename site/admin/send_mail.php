<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once "../vendor/autoload.php";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['name']) && isset($_POST['email']) && isset($_POST['subject']) && isset($_POST['body'])) {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $body = $_POST['body'];

    $mail = new PHPMailer(true);

    try {
        // Enable verbose debug output
        $mail->SMTPDebug = 3; // Detailed debug output
        $mail->Debugoutput = 'html'; // Display debug output in HTML

        $mail->isSMTP();
        $mail->Host = "REDACTED"; // cpanel SMTP server
        $mail->SMTPAuth = true;
        $mail->Username = "REDACTED"; // cpanel SMTP username
        $mail->Password = "REDACTED"; // cpanel SMTP password
        // $mail->SMTPSecure = "tls"; // Encryption (tls or ssl)
        $mail->Port = 587; // cpanel SMTP port

        // Sender info
        $mail->setFrom("password@maprostho.com.my", "MALAYSIAN ASSOCIATION FOR PROSTHODONTICS");
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        $response = "Email sent successfully!";
        echo "<script>
            alert('$response');
            window.location.href='message.php';
            </script>";
    } catch (Exception $e) {
        $response = "Something went wrong: <br>" . $mail->ErrorInfo;
        echo "<script>
            alert('$response');
            window.location.href='message.php';
            </script>";
    }
} else {
    // If not a POST request or missing parameters, redirect to message.php
    header("Location: message.php");
    exit();
}
?>
