<?php
include('includes/header.php');

$eid = $_GET['id'];
$titlenews = "";
$contentnews = "";
$timestampnews = "";
$imgnews = "";
$linknews = "";
$linknewsval = "";

$sql = "SELECT title,content,timestamp,set_date,venue,img_one,link FROM posts where id='$eid'";
$result = $link->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $titlenews = $row["title"];
        $contentnews = $row["content"];
        $timestampnews = $row["timestamp"];
        $imgnews = $row["img_one"];
        $linknews = $row["link"];
        if ($linknews == "" || $linknews == null) {
            $linknewsval = "N/A";
        } else {
            $linknewsval = "<a href='" . $linknews . "' target='_blank'>" . $linknews . "</a>";
        }
        break;
    }
}

?>

<div class="section-intro">
    <div class="container hero-about">
        <h2><b><?php echo $titlenews; ?></b></h2>
        <i class="text-muted">Posted on : <?php echo $timestampnews; ?></i>
    </div>
</div>
<div class="container">
    <div class="news-content pt-4 pb-4">

        <img src="img/post_img/<?php echo $imgnews; ?>" alt="" height="auto" width="100%" style="border-radius: 20px;">
        <br><br>
        <div class="card">
            <div class="card-body">
                <p><?php echo $contentnews; ?></p>
                Registration Link : <?php echo $linknewsval; ?>
            </div>
        </div>

    </div>
</div>

<?php include('includes/footer.php'); ?>