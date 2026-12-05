<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

echo $_GET['name'] . $_GET['email'];
$name = $_GET['name'];
$email = $_GET['email'];
$subject = "MAProstho Account Suspended Notice";
$body = '
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en-GB">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>MAProstho Account Suspended Notice</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <style type="text/css">
        a[x-apple-data-detectors] {
            color: inherit !important;
        }
    </style>

</head>

<body style="margin: 0; padding: 0;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
        <tr>
            <td style="padding: 20px 0 30px 0;">

                <table align="center" border="0" cellpadding="0" cellspacing="0" width="600"
                    style="border-collapse: collapse; border: 1px solid #cccccc;">
                    <tr>
                        <td align="center" bgcolor="#343a40" style="padding: 40px 0 30px 0;">
                            <img src="https://MAProstho.com.my/img/logo.png" alt="MAProstho" width="200" height="auto"
                                style="display: block;" /><br>
                            <h3 style="color: white;font-family: Arial, sans-serif;">MALAYSIAN ASSOCIATION
                                OF<br>AESTHETIC DENTISTRY</h4>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#ffffff" style="padding: 40px 30px 40px 30px;">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%"
                                style="border-collapse: collapse;">
                                <tr>
                                    <td style="color: #153643; font-family: Arial, sans-serif;">
                                        <h1 style="font-size: 24px; margin: 0;color:red;">Account Suspended Notice</h1>
                                    </td>
                                </tr>
                                <tr>
                                    <td
                                        style="color: #153643; font-family: Arial, sans-serif; font-size: 16px; line-height: 24px; padding: 20px 0 30px 0;">
                                        <p style="margin: 0;">Dear Sir/Mdm,
                                            We are sorry to give you this. But to be clear, this is a notice of your account suspension due to inactive account and end of renewal period.
                                            <br><br>
                                            To re-activate your account, please contact our administor and get their assist.
                                            <br><br>
                                            Kind regards,
                                            <br><br>
                                            <i>MAProstho Administrator</i>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#ee4c50" style="padding: 30px 30px;">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%"
                                style="border-collapse: collapse;">
                                <tr>
                                    <td style="color: #ffffff; font-family: Arial, sans-serif; font-size: 14px;">
                                        <p style="margin: 0;">© Copyright 2021. Malaysian Association of Aesthetic
                                            Dentistry . All rights reserved.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>
</body>

</html>
';

require_once "../vendor/autoload.php";

$mail = new PHPMailer(true);

// $mail->SMTPDebug = 3;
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

try {
    $mail->send();
    $response = "Email send successfully!";
    echo "<script>
    alert('$response');
    window.location.href='message.php';
    </script>";
} catch (Exception $e) {
    $response = "Something is wrong: <br>" . $mail->ErrorInfo;
    echo "<script>
    alert('$response');
    window.location.href='message.php';
    </script>";
}

// exit(json_encode(array("status" => $status, "response" => $response)));
