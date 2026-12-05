<?php
// 2register.php

session_start();
require 'billplz.php';
require_once "db_config.php";

// Initialize variables
$name = $email = $password = $confirm_password = $type = '';
$name_err = $email_err = $password_err = $confirm_password_err = $type_err = '';
$amount = 0;

// Membership fee mapping
$membership_fees = [
    'student'   => 30.00,
    'ordinary'  => 160.00,
    'associate' => 160.00,
    'life' => 800.00,
    // 'test' => 1.00,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $name = htmlspecialchars(trim($_POST['name'] ?? ''));
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $type = htmlspecialchars(trim($_POST['type'] ?? ''));
    $amount = $membership_fees[$type] ?? 0.00;

    // Validate type
    if (empty($type)) $type_err = "Please select the membership type.";

    // Validate email
    if (empty($email)) {
        $email_err = "Please enter an email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_err = "Invalid email format.";
    } else {
        $sql = "SELECT id FROM user WHERE email = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) $email_err = "This email is already taken.";
            mysqli_stmt_close($stmt);
        }
    }

    // Validate password
    if (empty($password)) $password_err = "REDACTED";
    elseif (strlen($password) < 6) $password_err = "REDACTED";

    if (empty($confirm_password)) $confirm_password_err = "REDACTED";
    elseif ($password !== $confirm_password) $confirm_password_err = "REDACTED";

    // If no errors, proceed
    if (empty($name_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err) && empty($type_err)) {
        $registrationData = [
            'name'       => $name,
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'type'       => $type,
            'amount'     => $amount,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $_SESSION['registration_data'] = $registrationData;

        // Save to JSON for record
        $jsonFile = 'submissions.json';
        $existingData = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) ?? [] : [];
        $existingData[] = $registrationData;
        file_put_contents($jsonFile, json_encode($existingData, JSON_PRETTY_PRINT));

        // Initiate payment with Billplz
        try {
            $billplz = new Billplz("REDACTED");
            $payment_data = [
                'collection_id'     => 'yx3euhjp',
                'email'             => $email,
                'name'              => $name,
                'amount'            => (int)($amount * 100),
                'description'       => "MAP Membership Registration - $type",
                'callback_url'      => 'https://dev.maprostho.com.my/auth/callback.php',
                'redirect_url'      => 'https://dev.maprostho.com.my/auth/success.php',
                'reference_1_label' => 'Registration ID',
                'reference_1'       => uniqid('MAPM-')
            ];

            list($header, $body) = $billplz->toArray($billplz->createBill($payment_data));

            if (!empty($body['url'])) {
                $_SESSION['billplz_id'] = $body['id'] ?? null;
                header('Location: ' . $body['url']);
                exit();
            } else {
                throw new Exception("No payment URL returned");
            }
        } catch (Exception $e) {
            error_log('Billplz Payment Error: ' . $e->getMessage());
            header("Location: index.php?error=" . urlencode("Payment error: " . $e->getMessage()));
            exit();
        }
    }
}

$type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Malaysian Association of Prosthodontics</title>
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" crossorigin="anonymous" />
    <style>
        body {
            background: linear-gradient(90deg, rgba(40, 49, 59, 1) 0%, rgba(72, 84, 97, 1) 100%);
        }
        .content {
            margin-top: 80px;
            width: 400px;
            text-align: center;
        }
        .navbar {
            height: 70px;
        }
        a:hover {
            text-decoration: none;
        }
        .card {
            border-radius: 15px;
        }
        .alert {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="mr-auto">
            <a class="btn btn-dark" href="../index.php"><i class="fas fa-chevron-left"></i>&nbsp;&nbsp;Back to homepage</a>
        </div>
    </nav>

    <div class="content mx-auto">
        <img src="https://i.ibb.co/L0Xr2hY/image.png" width="250" style="padding-bottom:20px;"><br>
        <h3 style="color: #ffffff;"><b>Malaysian Association of Prosthodontics</b></h3>
        <br>
        <div class="card shadow">
            <div class="card-body">
                <h2>New Register</h2>
                <p>Please fill in your credentials to register.</p>
                <?php if(!empty($name_err) || !empty($email_err) || !empty($password_err) || !empty($confirm_password_err) || !empty($type_err)): ?>
                    <div class="alert alert-danger">
                        <p class="mb-0">Please fix the following errors:</p>
                        <ul class="mb-0 pl-3 text-left">
                            <?php if(!empty($name_err)): ?><li><?php echo $name_err; ?></li><?php endif; ?>
                            <?php if(!empty($email_err)): ?><li><?php echo $email_err; ?></li><?php endif; ?>
                            <?php if(!empty($password_err)): ?><li><?php echo $password_err; ?></li><?php endif; ?>
                            <?php if(!empty($confirm_password_err)): ?><li><?php echo $confirm_password_err; ?></li><?php endif; ?>
                            <?php if(!empty($type_err)): ?><li><?php echo $type_err; ?></li><?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <div class="form-group <?php echo (!empty($type_err)) ? 'has-error' : ''; ?>">
                        <select name="type" class="form-control" onchange="updateAmount()" required>
                            <option value="default" disabled <?php echo empty($type) ? 'selected' : ''; ?>>Choose Type of Membership</option>
                            <option value="student" data-price="30" <?php echo ($type === 'student') ? 'selected' : ''; ?>>Student Member</option>
                            <option value="ordinary" data-price="160" <?php echo ($type === 'ordinary') ? 'selected' : ''; ?>>Ordinary Member*</option>
                            <option value="associate" data-price="160" <?php echo ($type === 'associate') ? 'selected' : ''; ?>>Associate Member*</option>
                            <option value="life" data-price="880" <?php echo ($type === 'life') ? 'selected' : ''; ?>>Life Member*</option>
                            <!--<option value="test" data-price="1" <?php echo ($type === 'test') ? 'selected' : ''; ?>>Test</option>-->
                        </select>
                        <span class="help-block text-danger"><?php echo $type_err; ?></span>
                    </div>

                    <div class="form-group <?php echo (!empty($email_err)) ? 'has-error' : ''; ?>">
                        <input type="email" name="email" class="form-control" placeholder="Email"
                               value="<?php echo htmlspecialchars($email); ?>" required>
                        <span class="help-block text-danger"><?php echo $email_err; ?></span>
                    </div>

                    <div class="form-group <?php echo (!empty($name_err)) ? 'has-error' : ''; ?>">
                        <input type="text" name="name" class="form-control" placeholder="Full Name"
                               value="<?php echo htmlspecialchars($name); ?>" required>
                        <span class="help-block text-danger"><?php echo $name_err; ?></span>
                    </div>

                    <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                        <span class="help-block text-danger"><?php echo $password_err; ?></span>
                    </div>

                    <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
                        <span class="help-block text-danger"><?php echo $confirm_password_err; ?></span>
                    </div>

                    <input type="hidden" name="amount" id="amountInput" value="<?php echo number_format($amount, 2, '.', ''); ?>">

                    <div class="form-group">
                        <div class="alert alert-info" id="amountToPay">Amount to Pay: RM <?php echo number_format($amount, 2); ?></div>
                    </div>

                    <div class="form-group">
                        <input type="submit" class="btn btn-success btn-block" value="Register">
                    </div>
                    <p><small>*Incl. RM80 entrance & 1-year subscription.</small></p>
                </form>
            </div>
        </div>
        <br>
        <p style="color: #ffffff;">Already have an account? <a href="../auth/login.php">Log-in here</a></p>
    </div>

    <script>
        function updateAmount() {
            const typeSelect = document.querySelector('select[name="type"]');
            const selectedOption = typeSelect.options[typeSelect.selectedIndex];
            const price = parseFloat(selectedOption.dataset.price) || 0;

            // Update the display
            document.getElementById('amountToPay').textContent = `Amount to Pay: RM ${price.toFixed(2)}`;

            // Update the hidden input
            document.getElementById('amountInput').value = price.toFixed(2);
        }

        // Ensure amount is correct on load
        document.addEventListener('DOMContentLoaded', updateAmount);
    </script>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>