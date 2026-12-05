<?php
/**
 * Simplified Membership Renewal Script
 */
session_start();
require 'billplz.php';
require_once 'db_config.php';

// Enable error logging to file instead of screen
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/renewal_errors.log');

// Function to log messages
function logMessage($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, ini_get('error_log'));
}

// Function to redirect with error
function redirectWithError($message) {
    logMessage("Error: " . $message);
    header("Location: ../admin/index.php?error=" . urlencode($message));
    exit();
}

// Check database connection
if (!$conn3) {
    redirectWithError("Database connection failed: Could not establish connection");
}
if ($conn3->connect_error) {
    redirectWithError("Database connection failed: " . $conn3->connect_error);
}

// Check for user ID
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || $_GET['id'] <= 0) {
    redirectWithError("Invalid or missing user ID");
}

$userId = (int)$_GET['id'];
logMessage("Processing renewal for user ID: " . $userId);

// Get user data
try {
    $stmt = $conn3->prepare("SELECT name, email, type FROM user WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Database error preparing statement: " . $conn3->error);
    }

    $stmt->bind_param("i", $userId);

    if (!$stmt->execute()) {
        throw new Exception("Query execution failed: " . $stmt->error);
    }

    // Bind results to variables
    $stmt->bind_result($name, $email, $type);
    if (!$stmt->fetch()) {
        throw new Exception("User not found");
    }

    $stmt->close();
    logMessage("User data retrieved - Name: $name, Email: $email, Type: $type");

    // Override type if provided in URL
    if (isset($_GET['type']) && !empty($_GET['type'])) {
        $type = trim($_GET['type']);
        logMessage("Type overridden from URL: $type");
    }

    // Determine payment amount
    $typeLower = strtolower(trim($type));
    switch ($typeLower) {
        case "student":
            $amount = 30.00; //30
            break;
        case "ordinary":
            $amount = 80.00;
            break;
        case "associate":
            $amount = 80.00;
            break;
        default:
            throw new Exception("Invalid membership type: " . htmlspecialchars($type));
    }

    logMessage("Membership type: $typeLower, Amount: $amount");

    // Store registration data in session
    $registrationData = [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'type' => ucfirst($typeLower),
        'amount' => $amount,
        'created_at' => date('Y-m-d H:i:s'),
        'reference_id' => 'MAP-' . uniqid()
    ];

    $_SESSION['registration_data'] = $registrationData;
    logMessage("Registration data stored in session: " . json_encode($registrationData));

    // Try to save to JSON file (non-critical)
    try {
        $jsonFile = __DIR__ . '/submissions.json';
        $existingData = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
        if (!is_array($existingData)) {
            $existingData = [];
        }
        $existingData[] = $registrationData;
        if (file_put_contents($jsonFile, json_encode($existingData, JSON_PRETTY_PRINT)) === false) {
            throw new Exception("Failed to write to JSON file");
        }
        logMessage("Saved to JSON file");
    } catch (Exception $e) {
        logMessage("Warning: Could not save to JSON file: " . $e->getMessage());
        // Continue anyway - this is not critical
    }

    // Process Billplz payment
    $billplz = new Billplz("REDACTED");
    
    $payment_data = [
        'collection_id' => 'yx3euhjp',
        'email' => $email,
        'name' => $name,
        'amount' => (int)($amount * 100), // Convert to cents
        'description' => "MAP Membership Renewal - " . ucfirst($typeLower),
        'callback_url' => 'https://dev.maprostho.com.my/admin/callback.php',
        'redirect_url' => 'https://dev.maprostho.com.my/admin/success.php?id=' . $userId,
        'reference_1_label' => 'User ID',
        'reference_1' => $userId // Use the actual user ID here
    ];

    logMessage("Payment request: " . json_encode($payment_data));

    list($header, $body) = $billplz->toArray($billplz->createBill($payment_data));

    logMessage("Billplz response: " . json_encode($body));

    if (!empty($body['error'])) {
        throw new Exception("Payment gateway error: " . json_encode($body['error']));
    }

    if (empty($body['url'])) {
        throw new Exception("No payment URL returned");
    }

    // Store billplz ID in session
    $_SESSION['billplz_id'] = $body['id'] ?? null;

    // Redirect to payment page
    logMessage("Redirecting to payment URL: " . $body['url']);
    header('Location: ' . $body['url']);
    exit();

} catch (Exception $e) {
    redirectWithError($e->getMessage());
}
?>