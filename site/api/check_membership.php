<?php
// File location: /home/maprosth/public_html/api/check_membership.php
// This runs on the MAP server where the database is localhost

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// MAP Database connection (localhost)
$servername = "dev.maprostho.com.my";
$username = "REDACTED";
$password = "REDACTED";
$database = "REDACTED";

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'error' => true,
        'message' => 'Database connection failed: ' . $conn->connect_error,
        'found' => false
    ]);
    exit();
}

// Get search parameters
$input = json_decode(file_get_contents('php://input'), true);
$ic_number = trim($input['ic'] ?? '');
$full_name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');

$found = false;
$member_data = null;
$search_method = null;

// Normalize IC if provided
$normalized_ic = !empty($ic_number) ? preg_replace('/[^0-9]/', '', $ic_number) : '';
$ic_with_dashes = !empty($normalized_ic) ? preg_replace('/(\d{6})(\d{2})(\d{4})/', '$1-$2-$3', $normalized_ic) : '';

// ========== METHOD 1: Search by IC Number ==========
if (!$found && !empty($ic_number)) {
    $ic_formats = [$normalized_ic, $ic_with_dashes, $ic_number];
    
    foreach ($ic_formats as $ic_format) {
        $stmt = $conn->prepare("SELECT ic, name, email, status, renewaldate FROM user WHERE ic = ?");
        if ($stmt) {
            $stmt->bind_param("s", $ic_format);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $found = true;
                $member_data = $row;
                $search_method = 'IC Number';
                break;
            }
            $stmt->close();
        }
    }
}

// ========== METHOD 2: Search by Name (if IC not found) ==========
if (!$found && !empty($full_name)) {
    // Try exact match first
    $stmt = $conn->prepare("SELECT ic, name, email, status, renewaldate FROM user WHERE name = ?");
    if ($stmt) {
        $stmt->bind_param("s", $full_name);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $found = true;
            $member_data = $row;
            $search_method = 'Name (exact match)';
        }
        $stmt->close();
    }
    
    // Try partial match if exact not found
    if (!$found && !empty($full_name)) {
        $partial_name = '%' . $full_name . '%';
        $stmt = $conn->prepare("SELECT ic, name, email, status, renewaldate FROM user WHERE name LIKE ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $partial_name);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $found = true;
                $member_data = $row;
                $search_method = 'Name (partial match)';
            }
            $stmt->close();
        }
    }
}

// ========== METHOD 3: Search by Email ==========
if (!$found && !empty($email)) {
    // Exact email match
    $stmt = $conn->prepare("SELECT ic, name, email, status, renewaldate FROM user WHERE email = ?");
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $found = true;
            $member_data = $row;
            $search_method = 'Email (exact match)';
        }
        $stmt->close();
    }
    
    // Try partial email match if exact not found
    if (!$found && !empty($email)) {
        $partial_email = '%' . $email . '%';
        $stmt = $conn->prepare("SELECT ic, name, email, status, renewaldate FROM user WHERE email LIKE ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $partial_email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $found = true;
                $member_data = $row;
                $search_method = 'Email (partial match)';
            }
            $stmt->close();
        }
    }
}

$conn->close();

if ($found) {
    $conference_date = '2026-07-10';
    $is_expired = strtotime($member_data['renewaldate']) < strtotime($conference_date);
    
    echo json_encode([
        'found' => true,
        'source' => 'MAP',
        'search_method' => $search_method,
        'ic' => $member_data['ic'],
        'name' => $member_data['name'],
        'email' => $member_data['email'],
        'status' => $member_data['status'],
        'renewaldate' => $member_data['renewaldate'],
        'expiry_date' => date('d M Y', strtotime($member_data['renewaldate'])),
        'is_expired' => $is_expired
    ]);
} else {
    echo json_encode([
        'found' => false,
        'source' => null,
        'message' => 'No member found with provided IC, Name, or Email'
    ]);
}
?>