<?php
session_start();
require_once "../includes/config.php";

// Check if user is coming from registration
if (!isset($_SESSION['user_email']) || !isset($_SESSION['amount'])) {
    // If not from registration, check if form was submitted directly
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        // Neither from registration nor direct form submission
        die("Error: Invalid access method.");
    }
}

// Get data from session if available, otherwise from POST
$name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : (isset($_POST['name']) ? trim($_POST['name']) : '');
$email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : (isset($_POST['email']) ? trim($_POST['email']) : '');
$amount = isset($_SESSION['amount']) ? $_SESSION['amount'] : (isset($_POST['amount']) ? intval($_POST['amount']) : 0);
$type = isset($_SESSION['user_membership']) ? $_SESSION['user_membership'] : (isset($_POST['membership']) ? trim($_POST['membership']) : '');
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Check for missing required fields
if (empty($name) || empty($email) || empty($amount) || empty($type)) {
    die("Error: Missing required fields.");
}

$billplz_api_key = "REDACTED";
$collection_id = "yx3euhjp";
$callback_url = "https://dev.maprostho.com.my/auth/payment_callback.php";

// Membership type descriptions
$fees = [
    "student" => "Student",
    "ordinary" => "Ordinary",
    "life" => "Life",
    "associate" => "Associate"
];

// Ensure membership type is valid
$description = isset($fees[$type]) ? $fees[$type] . " Registration Fees" : "Registration Fees";

// Create payment record in database
$payment_id = uniqid("MAP");
$sql = "INSERT INTO payment (payment_id, user_id, amount, payment_type, status, created_at) 
        VALUES (?, ?, ?, ?, 'active', NOW())";

if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "siis", $payment_id, $user_id, $amount, $type);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Prepare API request data
$data = [
    "collection_id" => $collection_id,
    "email" => $email,
    "name" => $name,
    "amount" => $amount,
    "description" => $description,
    "callback_url" => $callback_url . "?payment_id=" . $payment_id . "&user_id="REDACTED"&type=" . $type,
    "redirect_url" => "https://dev.maprostho.com.my/auth/payment_success.php?payment_id=" . $payment_id
];

// Initialize cURL session
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://www.billplz.com/api/v3/bills");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_USERPWD, $billplz_api_key . ":");
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
$response = curl_exec($ch);
$http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Decode response
$result = json_decode($response, true);

// Log the response for debugging
file_put_contents("billplz_logs.txt", date('Y-m-d H:i:s') . " - Request: " . json_encode($data) . " Response: " . $response . PHP_EOL, FILE_APPEND);

// Handle API response
if ($http_status === 200 && isset($result['url'])) {
    // Update payment record with billplz ID
    if (isset($result['id'])) {
        $billplz_id = $result['id'];
        $update_sql = "UPDATE payment SET billplz_id = ? WHERE payment_id = ?";
        if ($stmt = mysqli_prepare($link, $update_sql)) {
            mysqli_stmt_bind_param($stmt, "ss", $billplz_id, $payment_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    
    // Clear session data that's no longer needed
    unset($_SESSION['amount']);
    
    // Redirect to Billplz payment page
    header("Location: " . $result['url']);
    exit();
} else {
    echo "Error creating Billplz bill. Response: " . htmlspecialchars($response);
    echo "<br><a href='../index.php'>Return to homepage</a>";
}

// Close database connection
mysqli_close($link);
?>