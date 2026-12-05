<?php

include('header.php');

if ($admin != true) {
    header("location: index.php");
    exit;
}

?>

<div class="container">
    <div class="row">
        <div class="col-sm-3">
            <?php include('sidenav.php'); ?>
        </div>
        <div class="col-sm-9 mb-4">
            <div class="card">
                <div class="card-body">
                    <h3>Manage Payment</h3>
                    <hr>
                    <table class="display table table-striped" id="usertbl">
                        <thead>
                            <tr>
                                <th scope="col">User</th>
                                <th scope="col">Upload Date</th>
                                <th scope="col">Receipt</th>
                                <th scope="col">Status</th>
                                <th scope="col">Payment Desc.</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php

                            $sql = "SELECT user.email, payment.id, payment.uploaded_date, payment.receipt_img, payment.approved,
                            payment.payment_desc FROM payment INNER JOIN user ON payment.user_id=user.id order by payment.approved asc";
                            $result = $link->query($sql);
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $email = $row["email"];
                                    $date = $row["uploaded_date"];
                                    $receipt = $row["receipt_img"];
                                    $status = $row["approved"];
                                    $desc = $row["payment_desc"];
                                    $id = $row["id"];
                            ?>
                                    <tr>
                                        <td><?php echo $email; ?></td>
                                        <td><?php echo $date; ?></td>
                                        <td><a href="<?php echo $receipt; ?>" target="_blank">View</a></td>
                                        <td>
                                            <?php
                                            if ($status == "approved") {
                                                echo "<p style='color:#28a745'>Approved</div>";
                                            } else {
                                                echo "<p style='color:#dc3545'>Pending</div>";
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo $desc; ?></td>
                                        <?php
                                        if ($status == "pending") {
                                            echo '<td><a href="approve.php?id=' . $id . '&email='. $email .'" name="" class="btn btn-danger btn-sm">Approve Now</a></td>';
                                        } else {
                                            echo '<td><a class="btn btn-secondary btn-sm disabled">Approved</a></td>';
                                        }
                                        ?>

                                    </tr>
                            <?php
                                }
                            } else {
                                echo '
                                    <tr>
                                        <td colspan="6">No payment history yet!</td>
                                    </tr>
                                ';
                            }
                            ?>
                        </tbody>
                    </table>
                    <hr>


                </div>
            </div>
        </div>
    </div>
</div>

<?php include('footer.php'); ?>