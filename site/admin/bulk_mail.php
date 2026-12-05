<?php
require_once "../includes/config.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['subjectbulk']) && isset($_POST['bodybulk'])) {

    $subject = $_POST['subjectbulk'];
    $body = $_POST['bodybulk'];

    require_once "../vendor/autoload.php";

    $mail = new PHPMailer(true);

    $sql = "SELECT name,email FROM user where name!='webmaster'";
    $result = $link->query($sql);
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $rname = $row["name"];
            $remail = $row["email"];

            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host = "REDACTED"; // cpanel SMTP server
            $mail->SMTPAuth = true;
            $mail->Username = "REDACTED"; // cpanel SMTP username
            $mail->Password = "REDACTED"; // cpanel SMTP password
            // $mail->SMTPSecure = "tls"; // Encryption (tls or ssl)
            $mail->Port = 587; // cpanel SMTP port

            // Sender info
            $mail->setFrom("password@maprostho.com.my", "MALAYSIAN ASSOCIATION FOR PROSTHODONTICS");

            $mail->addAddress($remail, $rname);

            $mail->isHTML(true);

            $mail->Subject = $subject;
            $mail->Body = $body;

            try {
                $mail->send();
                $response = $remail . " : Email send successfully!";
				echo $response;
            } catch (Exception $e) {
                $status = "failed";
                $response = "Something is wrong: <br>" . $mail->ErrorInfo;
            }

            // exit(json_encode(array("status" => $status, "response" => $response)));
            $mail->ClearAddresses();
        }
    }else{
        echo "No registered user!";
    }
}
