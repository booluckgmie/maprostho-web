<?php
session_start();
require 'db_config.php'; // make sure this sets up $conn properly

$supporting_document_path = null;
$registration_success = false;
$full_name = '';

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $full_name = htmlspecialchars(trim($_POST['full_name'] ?? ''));

    // File upload handling
    if (isset($_FILES['supporting_document']) && $_FILES['supporting_document']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $filename = basename($_FILES["supporting_document"]["name"]);
        $target_file = $upload_dir . uniqid() . "_" . $filename;

        if (move_uploaded_file($_FILES["supporting_document"]["tmp_name"], $target_file)) {
            $supporting_document_path = $target_file;
        } else {
            die("Error uploading file.");
        }
    }

    // Insert into database
    $stmt = $conn2->prepare("INSERT INTO test (title, full_name, supporting_document) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $full_name, $supporting_document_path);

    if ($stmt->execute()) {
        $registration_success = true;
    } else {
        die("Database error: " . $stmt->error);
    }
    $stmt->close();
    $conn2->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration | MAP AGM 2025</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f7f9;
            font-family: 'Arial', sans-serif;
        }
        .container {
            max-width: 700px;
            margin-top: 40px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .card-header {
            background-color: #007bff;
            color: white;
            border-radius: 10px 10px 0 0;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

<div class="container">
    <?php if ($registration_success): ?>
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-success">✓ Registration Successful</h3>
                <p class="lead">Thank you, <strong><?= htmlspecialchars($full_name) ?></strong>!</p>
                <p>Your information has been recorded. A confirmation email will be sent shortly.</p>
                <a href="register.php" class="btn btn-primary mt-3">Register Another</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header text-center">
                <h4 class="mb-0">MAP AGM 2025 Registration</h4>
            </div>
            <div class="card-body">
                <form action="testupload.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Title*</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name*</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Upload Required Document*</label>
                        <input type="file" name="supporting_document" class="form-control" required>
                        <small class="form-text text-muted">
                            Please upload the required document for your selected category.
                        </small>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Register Now</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
