<?php
include('header.php');

// Admin check
if (!isset($admin) || $admin !== true) {
    header("location: index.php");
    exit;
}

// CSV conversion function
function convertToCSV($data) {
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Email', 'Name', 'Status']);
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
}

// Download CSV
if (isset($_POST['download_csv'])) {
    $result = $link->query("SELECT email, name, status FROM user WHERE name != 'maprosth'");
    $csvData = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $csvData[] = [
                htmlspecialchars($row["email"]),
                htmlspecialchars($row["name"]),
                $row["status"] === "active" ? "Active" : "Inactive"
            ];
        }
    }

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="member_data.csv"');
    convertToCSV($csvData);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<body>
<div class="container">
    <div class="row">
        <div class="col-sm-3">
            <?php include('sidenav.php'); ?>
        </div>
        <div class="col-sm-9 mb-4">
            <div class="card">
                <div class="card-body">
                    <h3>Member Directory</h3>
                    <hr>
                    <table class="display table table-striped" id="usertbl">
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Name</th>
								<th >Membership</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $result = $link->query("SELECT * FROM user WHERE name != 'webmaster'");
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $id = $row["id"];
                                $statusText = $row["status"] === "active" ? "<b style='color:blue'>Active</b>" : "<b style='color:red'>Inactive</b>";
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($row["email"]) ?></td>
                                <td><?= htmlspecialchars($row["name"]) ?></td>
								<td><?= htmlspecialchars($row["type"]) ?></td>
                                <td><?= $statusText ?></td>
                                <td>
                                    <a class="btn btn-primary btn-sm" data-toggle="modal" data-target="#view<?= $id ?>">View</a>
                                    <?php if (empty($row["status"]) || $row["status"] === "inactive") { ?>                                 
									<a href="activate.php?id=<?= $id ?>" class="btn btn-danger btn-sm">⋮</a>
                                            <?php } else { ?>
                                                <a href="deactivate.php?id=<?php echo $id ?>" class="btn btn-danger btn-sm">Deactivate</a>
                                            <?php } ?>
                                        </td>
                            </tr>

                            <!-- Modal for viewing details -->
                            <div id="view<?= $id ?>" class="modal fade" role="dialog">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h4 class="modal-title" style="color:white;">User Details (<?= htmlspecialchars($row["name"]) ?>)</h4>
                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body">
                                            <!-- Personal Info -->
                                            <div class="card shadow-sm m-2">
                                                <div class="card-body">
                                                    <h5>Personal Info</h5><hr>
                                                    <center>
                                                        <img src="<?= $row["img"] ?: '../img/user.jpg' ?>" height="150px" style="border-radius:50%;">
                                                    </center><br>
                                                    <div class="row">
                                                        <div class="col-sm-6">
                                                            Name: <b><?= htmlspecialchars($row["name"]) ?></b><br>
                                                            Title: <b><?= htmlspecialchars($row["title"]) ?></b><br>
                                                            IC: <b><?= htmlspecialchars($row["ic"]) ?></b><br>
                                                            Email: <b><?= htmlspecialchars($row["email"]) ?></b><br>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            Gender: <b><?= htmlspecialchars($row["sex"]) ?></b><br>
                                                            Mobile: <b><?= htmlspecialchars($row["mtel"]) ?></b><br>
                                                            Office Tel: <b><?= htmlspecialchars($row["otel"]) ?></b><br>
                                                            Membership No.: <b><?= htmlspecialchars($row["fax"]) ?></b><br>
                                                        </div>
                                                    </div>
                                                    Address:<br>
                                                    <b><?= htmlspecialchars($row["ad_st1"] . ", " . $row["ad_st2"] . ", " . $row["postcode"] . ", " . $row["city"] . ", " . $row["state"]) ?></b>
                                                </div>
                                            </div>

                                            <!-- Career & Education -->
                                            <div class="card shadow-sm m-2">
                                                <div class="card-body">
                                                    <h5>Career & Education</h5><hr>
                                                    MDC No: <b><?= htmlspecialchars($row["mdc_no"]) ?></b><br>
                                                    Practice: <b><?= htmlspecialchars($row["practice"]) ?></b><br>
                                                    Organization: <b><?= htmlspecialchars($row["organization"]) ?></b><br><br>

                                                    <div class="card m-2" style="background-color:bisque">
                                                        <div class="card-body">
                                                            University: <b><?= htmlspecialchars($row["uni1"]) ?></b><br>
                                                            Graduation: <b><?= htmlspecialchars($row["grad1"]) ?></b><br>
                                                            Certification: <b><?= htmlspecialchars($row["cert1"]) ?></b><br>
                                                        </div>
                                                    </div>
                                                    <div class="card m-2" style="background-color:bisque">
                                                        <div class="card-body">
                                                            University: <b><?= htmlspecialchars($row["uni2"]) ?></b><br>
                                                            Graduation: <b><?= htmlspecialchars($row["grad2"]) ?></b><br>
                                                            Certification: <b><?= htmlspecialchars($row["cert2"]) ?></b><br>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Membership Info -->
                                            <div class="card shadow-sm m-2">
                                                <div class="card-body">
                                                    <h5>Membership Info</h5><hr>
                                                    Created: <b><?= htmlspecialchars($row["created_at"]) ?></b><br>
                                                    Joined MAP: <b><?= htmlspecialchars($row["joindate"]) ?></b><br>
                                                    Last Renewal: <b><?= htmlspecialchars($row["renewaldate"]) ?></b><br>
                                                    Type: <b><?= htmlspecialchars($row["type"]) ?></b><br>
                                                    Status: <?= $statusText ?><br>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php
                            }
                        } else {
                            echo '<tr><td colspan="4">No registered member yet!</td></tr>';
                        }
                        ?>
                        </tbody>
                    </table>

                    <!-- Download CSV Button -->
                    <form method="post" action="">
                        <button type="submit" class="btn btn-primary" name="download_csv">Download CSV</button>
                    </form>
                    <hr>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include('footer.php'); ?>
</body>
</html>
