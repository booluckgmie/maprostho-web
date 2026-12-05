<?php
// registration_list.php

session_start(); // Start the session

// Password protection
$password = "REDACTED";

// Logout functionality
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: registration_list.php"); // Redirect to force login
    exit;
}

// Check if already authenticated
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    $error_message = ""; // Initialize error message
    if (isset($_POST['password'])) {
        if ($_POST['password'] === $password) {
            $_SESSION['authenticated'] = true; // Set authentication flag
        } else {
            $error_message = "Incorrect password.";
        }
    }
    if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
        // Display password popup
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Password Required</title>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
            <style>
                #passwordModal {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background-color: rgba(0, 0, 0, 0.5); /* Semi-transparent background */
                    z-index: 1000; /* Ensure it's on top */
                }
                .modal-content {
                    width: 100%;
                    max-width: 400px;
                }
            </style>
        </head>
        <body>
            <div id="passwordModal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">🔑 Secure Access</h5>
                    </div>
                    <div class="modal-body">
                        <form method="post">
                            <div class="mb-3">
                                <label for="password" class="form-label"><p>Please enter your password to continue.</p></label>
                                <input type="password" name="password" id="password" class="form-control" required>
                                <?php if ($error_message): ?>
                                    <div class="text-danger"><?php echo $error_message; ?></div>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit</button>
                        </form>
                    </div>
                </div>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
        </body>
        </html>
        <?php
        exit;
    }
}

require 'db_config.php';

// Search and filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_column = isset($_GET['filter_column']) ? $_GET['filter_column'] : '';
$filter_value = isset($_GET['filter_value']) ? $_GET['filter_value'] : '';
$download_csv = isset($_GET['download_csv']);

// Base SQL query
$sql = "SELECT * FROM registrations WHERE 1=1";

// Apply search
if (!empty($search)) {
    $sql .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%' OR nric_passport LIKE '%$search%')";
}

// Apply filter
if (!empty($filter_column) && !empty($filter_value)) {
    $sql .= " AND $filter_column = '$filter_value'";
}

$result = $conn2->query($sql);

if ($download_csv && $result->num_rows > 0) {
    // Generate CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="registrations.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, array('Title', 'Full Name', 'Email', 'Phone', 'Institution', 'Attendance Category', 'Amount', 'Status', 'Created At', 'Participant Type', 'Participant2 Name', 'Participant2 Email', 'Participant3 Name', 'Participant3 Email')); // Header row with added fields

    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit; // Stop further page rendering
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration List</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .group-registration {
            cursor: pointer;
            background-color: #f0f8ff; /* Light blue background to highlight group registrations */
        }
        .group-details {
            background-color: #f5f5f5;
            padding: 15px;
            margin-top: 5px;
            border-radius: 5px;
        }
        .group-details-row {
            background-color: #f9f9f9;
        }
        .participant-type {
            margin-right: 5px;
        }
        tr.group-registration:hover {
            background-color: #e6f2ff; /* Slightly darker blue on hover */
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h2>Registration List</h2>

        <form method="get" class="mb-3">
            <div class="row">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="filter_column" class="form-select">
                        <option value="">Select Column</option>
                        <option value="title" <?php if ($filter_column === 'title') echo 'selected'; ?>>Title</option>
                        <option value="full_name" <?php if ($filter_column === 'full_name') echo 'selected'; ?>>Full Name</option>
                        <option value="email" <?php if ($filter_column === 'email') echo 'selected'; ?>>Email</option>
                        <option value="phone_mobile" <?php if ($filter_column === 'phone_mobile') echo 'selected'; ?>>Phone Mobile</option>
                        <option value="institution" <?php if ($filter_column === 'institution') echo 'selected'; ?>>Institution</option>
                        <option value="attendance_category" <?php if ($filter_column === 'attendance_category') echo 'selected'; ?>>Attendance Category</option>
                        <option value="status" <?php if ($filter_column === 'status') echo 'selected'; ?>>Status</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="filter_value" class="form-control" placeholder="Filter Value" value="<?php echo htmlspecialchars($filter_value); ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="registration_list.php" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Institution</th>
                    <th>Attendance Category</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Participant Type</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        // Check if this is a group registration
                        $isGroup = stripos($row['attendance_category'], 'group') !== false;

                        // Start the row with a class if it's a group registration
                        echo "<tr" . ($isGroup ? " class='group-registration' data-id='" . $row['id'] . "'" : "") . ">";
                        echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['phone_mobile']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['institution']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['attendance_category']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['amount']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                        echo "<td>" . $row['created_at'] . "</td>";

                        // Display button selection for participant type
                        echo "<td>";
                        echo '<button class="btn btn-sm ' . ($row['participant_type'] === 'Participant' ? 'btn-primary' : 'btn-outline-primary') . ' participant-type" data-id="' . $row['id'] . '" data-value="Participant" ' . ($row['participant_type'] === 'Participant' ? 'disabled' : '') . '>Participant</button>';
                        echo '<button class="btn btn-sm ' . ($row['participant_type'] === 'Presenter' ? 'btn-warning' : 'btn-outline-warning') . ' participant-type" data-id="' . $row['id'] . '" data-value="Presenter" ' . ($row['participant_type'] === 'Presenter' ? 'disabled' : '') . '>Presenter</button>';
                        echo "</td>";

                        echo "</tr>";

                        // If it's a group registration, add an additional hidden row for group details
                        if ($isGroup) {
                            echo "<tr class='group-details-row' id='details-" . $row['id'] . "' style='display:none;'>";
                            echo "<td colspan='10'>";
                            echo "<div class='group-details'>";
                            echo "<h5>Group Members</h5>";
                            echo "<div class='row'>";
                            echo "<div class='col-md-6'>";
                            echo "<p><strong>Participant 2 Name:</strong> " . htmlspecialchars($row['participant2_name'] ?? 'N/A') . "</p>";
                            echo "<p><strong>Participant 2 Email:</strong> " . htmlspecialchars($row['participant2_email'] ?? 'N/A') . "</p>";
                            echo "</div>";
                            echo "<div class='col-md-6'>";
                            echo "<p><strong>Participant 3 Name:</strong> " . htmlspecialchars($row['participant3_name'] ?? 'N/A') . "</p>";
                            echo "<p><strong>Participant 3 Email:</strong> " . htmlspecialchars($row['participant3_email'] ?? 'N/A') . "</p>";
                            echo "</div>";
                            echo "</div>";
                            echo "</div>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    }
                } else {
                    echo "<tr><td colspan='10'>No registrations found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        <div class="d-flex justify-content-between mt-3">
            <a href="?logout=1" class="btn btn-danger">Logout</a>
            <form method="get">
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <input type="hidden" name="filter_column" value="<?php echo htmlspecialchars($filter_column); ?>">
                <input type="hidden" name="filter_value" value="<?php echo htmlspecialchars($filter_value); ?>">
                <button type="submit" name="download_csv" value="1" class="btn btn-success">Download CSV</button>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Toggle group details when clicking on a group registration row
        $(document).on('click', '.group-registration', function() {
            var id = $(this).data('id');
            $('#details-' + id).toggle();

            // Debug logging
            console.log('Clicked on group registration with ID:', id);
            console.log('Target element:', '#details-' + id);
            console.log('Element exists:', $('#details-' + id).length > 0);
        });

        // Prevent the click event from propagating when clicking on participant type buttons
        $(document).on('click', '.participant-type', function(e) {
            e.stopPropagation();
            var participantType = $(this).data('value');
            var registrationId = $(this).data('id');
            var button = $(this);

            // AJAX call to update the type in the database
            $.ajax({
                url: 'update_participant_type.php', // The PHP file to handle the update
                method: 'POST',
                data: {
                    id: registrationId,
                    participant_type: participantType
                },
                success: function(response) {
                    // Update UI based on selection
                    if (participantType === 'Participant') {
                        button.removeClass('btn-outline-primary').addClass('btn-primary').prop('disabled', true);
                        button.siblings('.participant-type[data-value="Presenter"]').removeClass('btn-warning').addClass('btn-outline-warning').prop('disabled', false);
                    } else {
                        button.removeClass('btn-outline-warning').addClass('btn-warning').prop('disabled', true);
                        button.siblings('.participant-type[data-value="Participant"]').removeClass('btn-primary').addClass('btn-outline-primary').prop('disabled', false);
                    }

                    // Show success message
                    alert('Participant type updated successfully!');
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    console.error('Response:', xhr.responseText);
                    alert('Error updating participant type: ' + error);
                }
            });
        });
    });
    </script>
</body>
</html>

<?php $conn2->close(); ?>