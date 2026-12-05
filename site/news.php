<?php include('includes/header.php'); ?>

<div class="section-intro">
    <div class="container hero-about">
        <h2><b>Our Latest Events</b></h2>
    </div>
</div>
<div class="container">
    <div class="news-content pt-4 pb-4">
        <?php
        $sql = "SELECT id,title,content,timestamp,set_date,venue,img_one,link FROM posts where category='news' order by timestamp desc";
        $result = $link->query($sql);
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $eid = $row["id"];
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
        ?>
                <a href="news-full.php?id=<?php echo $eid; ?>">
                    <div class="card mt-4 mb-4">
                        <div class="card-header border-0 pt-4 pl-4 pr-4" style="background-image: url('img/post_img/<?php echo $imgnews; ?>');background-size:cover;background-position:50%,50%;height:300px;color:white">
                            <h3 style="text-shadow: 2px 2px 5px black;text-decoration: none;color:white;"><b><?php echo $titlenews; ?></b></h3>
                            <a style="font-size:small;text-shadow: 2px 2px 5px black;"><i><?php echo $timestampnews; ?></i></a>
                        </div>
                        <div class="card-body">
                            <p>
                                <?php echo mb_strimwidth($contentnews, 0, 500, "..."); ?>
                            </p>
                            Registration link : <?php echo $linknewsval ?>
                        </div>
                    </div>
                </a>

            <?php
            }
        } else {
            ?>

            <div class="card">
                <div class="card-body">
                    <center>No News Post Yet</center>
                </div>
            </div>

        <?php
        }
        ?>
    </div>
</div>

<?php include('includes/footer.php'); ?>