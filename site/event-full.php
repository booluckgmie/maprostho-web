<?php
include('includes/header.php');

$eid = $_GET['id'];
$titleevent = "";
$contentevent = "";
$timestampevent = "";
$dateevent = "";
$venueevent = "";
$imgevent = "";
$linkevent = "";
$linkeventval = "";

$sql = "SELECT title,content,link,timestamp,set_date,venue,img_one FROM posts where id='$eid'";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $titleevent = $row["title"];
        $contentevent = $row["content"];
        $timestampevent = $row["timestamp"];
        $dateevent = $row["set_date"];
        $venueevent = $row["venue"];
        $imgevent = $row["img_one"];
        $linkevent = $row["link"];

        if ($linkevent == "" || $linkevent == null) {
            $linkeventval = "N/A";
        } else {
            $linkeventval = "<a href='" . $linkevent . "'>" . $linkevent . "</a>";
        }
        break;
    }
}

?>

<div class="section-intro">
    <div class="container hero-about">
        <h2><b><?php echo $titleevent; ?></b></h2>
        <i class="text-muted">Posted on : <?php echo $timestampevent; ?></i>
    </div>
</div>
<div class="container">
    <div class="news-content pt-4 pb-4">

        <img src="img/post_img/<?php echo $imgevent; ?>" alt="" height="auto" width="100%" style="border-radius: 20px;">
        <br><br>
        <div class="card">
            <div class="card-body">
                <ul>
                    <li>Event Date/Time : <b><?php echo $dateevent; ?></b></li>
                    <li>Event Venue : <b><?php echo $venueevent; ?></b></li>
                </ul>
                <p><?php echo $contentevent; ?></p>
                Link : <?php echo $linkeventval; ?>
            </div>
        </div>

    </div>
</div>

<?php include('includes/footer.php'); ?>