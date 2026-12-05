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
                    <div class="row mb-3">
                        <div class="col-sm-9">
                            <h3>Member Messages</h3>
                        </div>
                        <div class="col-sm-3">
                            <a class="btn btn-outline-danger btn-block" data-toggle="modal" data-target="#bulk"><i class="far fa-edit"></i>&nbsp;&nbsp;Send To All</a>
                            <!--create events Modal -->
                            <div id="bulk" class="modal fade" role="dialog">
                                <div class="modal-dialog modal-lg">
                                    <!-- Modal content-->
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h4 class="modal-title" style="color: white;">Send To All Custom Message</h4>
                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body">
                                            <form id="bulkform" method="POST" action="bulk_mail.php">
                                                <div class="form-group">
                                                    <label for="subject">Subject :</label>
                                                    <input class="form-control" type="text" name="subjectbulk" id="subject" placeholder="Your subject">
                                                </div>
                                                <div class="form-group">
                                                    <label for="message">Message :</label>
                                                    <textarea class="form-control" id="body" name="bodybulk" rows="7" placeholder="Type your message"></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-primary">Submit</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <table class="display table table-striped" id="usertbl">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT id,name,email FROM user where name!='webmaster'";
                            $result = $link->query($sql);
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $id = $row["id"];
                                    $email = $row["email"];
                                    $name = $row["name"];
                            ?>
                                    <tr>
                                        <td><?php echo $name; ?></td>
                                        <td><?php echo $email; ?></td>
                                        <td><a class="btn btn-primary btn-sm" data-toggle="modal" data-target="#send<?php echo $id; ?>">Send</a></td>

                                        <!--send Item Modal -->
                                        <div id="send<?php echo $id; ?>" class="modal fade" role="dialog">
                                            <div class="modal-dialog modal-lg">
                                                <!-- Modal content-->
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h4 class="modal-title" style="color: white;">Send to (<?php echo $name; ?>)</h4>
                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <h4 class="sent-notification"></h4>
                                                        <div class="alert alert-warning" role="alert">
                                                            <h4>Quick Send</h4>
                                                            <hr>
                                                            <a href="renew_mail.php?name=<?php echo $name ?>&email=<?php echo $email ?>" class="btn btn-info btn-sm">Subscription Renewal</a>
                                                            <a href="suspended_mail.php?name=<?php echo $name ?>&email=<?php echo $email ?>" class="btn btn-info btn-sm">Account Suspended</a>
                                                        </div>
                                                        <div class="alert alert-warning" role="alert">
                                                            <h4>Custom Messages</h4>
                                                            <hr>
                                                            <form id="messageform" method="POST" action="send_mail.php">
                                                                <div class="form-group">
                                                                    <label for="subject">Email :</label>
                                                                    <input class="form-control" type="email" name="email" id="email" value="<?php echo $email; ?>" placeholder="Email address">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="subject">Name :</label>
                                                                    <input class="form-control" type="text" name="name" id="name" value="<?php echo $name; ?>" placeholder="Name">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="subject">Subject :</label>
                                                                    <input class="form-control" type="text" name="subject" id="subject" placeholder="Your subject">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="message">Message :</label>
                                                                    <textarea class="form-control" id="body" name="body" rows="5" placeholder="Type your message"></textarea>
                                                                </div>
                                                                <button type="submit" class="btn btn-primary">Submit</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </tr>

                            <?php
                                }
                            } else {
                                echo '
                                    <tr>
                                        <td colspan="3">No registered member yet!</td>
                                    </tr>
                                ';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('footer.php') ?>