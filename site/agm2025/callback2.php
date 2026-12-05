<?php
//callback.php
require_once "../includes/config.php";
require 'email_function.php';

function logEvent($filename, $message) {
    $logDir = 'logs/';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logDir . $filename, date('Y-m-d H:i:s') . " - " . $message . PHP_EOL, FILE_APPEND);
}

try {
    $billplz_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);
    $billplz_paid = filter_input(INPUT_GET, 'paid', FILTER_VALIDATE_BOOLEAN);

    if (empty($billplz_id)) {
        throw new Exception("Missing Bill ID");
    }

    // Verify Billplz bill status via API
    $verifyBill = verifyBillStatus($billplz_id);

    if ($billplz_paid && $verifyBill['paid']) {
        $conn2->begin_transaction();

        // Retrieve registration data from session
        session_start();
        $registration_data = $_SESSION['registration_data'];

        // Insert registration data into database
        $stmt = $conn2->prepare("INSERT INTO registrations2 (name, type, email, status) VALUES (?, ?, ?, 'Paid')");
        $stmt->bind_param("sssd", 
            $registration_data['name'], 
            $registration_data['type'], 
            $registration_data['email']
        );
        
        if ($stmt->execute()) {
            $registration_id = $stmt->insert_id;

            // Send confirmation email
            $email_body = "Dear {$registration_data['name']}, your payment for the 15th MAP Scientific Meeting & AGM 2025 ({$registration_data['type']}) has been successfully processed.";
            sendEmail($registration_data['email'], "Payment Confirmation", $email_body);

            $conn2->commit();
            logEvent('payment_success.log', "Payment successful for bill_id: " . $billplz_id);
            echo "Payment processed successfully.";
        } else {
            throw new Exception("Failed to insert registration data into database");
        }
    } else {
        logEvent('payment_failed.log', "Payment failed for bill_id: " . $billplz_id);
        echo "Payment not completed.";
    }
} catch (Exception $e) {
    if (isset($conn2) && $conn2->in_transaction()) {
        $conn2->rollback();
    }
    logEvent('callback_errors.log', "Error: " . $e->getMessage());
    http_responsecode(500);
            echo "An error occurred: " . $e->getMessage();
        } finally {
            if (isset($stmt)) {
                $stmt->close();
            }
            if (isset($conn2)) {
                $conn2->close();
            }
        }

        function verifyBillStatus($bill_id) {
            $api_key = 'REDACTED'; // Replace with your actual Billplz API key
            $base_url = "https://www.billplz.com/api/v3/bills/";
            $url = $base_url . $bill_id;

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, $api_key . ":");

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                error_log('cURL error: ' . curl_error($ch));
                return ['paid' => false];
            }

            curl_close($ch);

            $result = json_decode($response, true);

             // Log the API response for debugging
            logEvent('billplz_response.log', "Billplz API response for bill_id $bill_id: " . print_r($result, true));

            return ['paid' => isset($result['paid']) ? $result['paid'] : false];
        }

        ?>