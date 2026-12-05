<?php include('includes/header.php'); ?>

<div class="section-intro">
    <div class="container hero-about">
        <h2><b>Our Past Events</b></h2>
    </div>
</div>
<div class="container">
    <div class="news-content pt-4 pb-4">

        <?php
        $sql = "SELECT id,title,content,link,timestamp,set_date,venue,img_one FROM posts where category='events' order by timestamp desc";
        $result = $link->query($sql);
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $eid = $row["id"];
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
        ?>
                <a href="event-full.php?id=<?php echo $eid; ?>">
                    <div class="card mt-4 mb-4">
                        <div class="card-header border-0 pt-4 pl-4 pr-4" style="background-image: url('img/post_img/<?php echo $imgevent; ?>');background-size:cover;background-position:50%,50%;height:300px;color:white">
                            <h3 style="text-shadow: 2px 2px 5px black;text-decoration: none;color:white;"><b><?php echo $titleevent; ?></b></h3>
                            <a style="font-size:small;text-shadow: 2px 2px 5px black;"><i><?php echo $timestampevent; ?></i></a>
                        </div>
                        <div class="card-body">
                            <ul>
                                <li>Event Date/Time : <?php echo $dateevent; ?></li>
                                <li>Event Venue : <?php echo $venueevent; ?></li>
                            </ul>
                        </div>
                    </div>
                </a>
            <?php
            }
        } else {
            ?>

            <div class="card">
                <div class="card-body">
                    <center>No Event Post Yet</center>
                </div>
            </div>

        <?php
        }
        ?>

    </div>
</div>

<?php include('includes/footer.php'); ?>