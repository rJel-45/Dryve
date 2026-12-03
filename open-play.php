<?php
    session_start();
    date_default_timezone_set('Asia/Manila');

    $activepage = "open-play";

    $serverName = "rJel\SQLEXPRESS";
    $connectionOptions = [
        "Database" => "Dryve",
        "Uid" => "",
        "PWD" => ""
    ];
    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if($conn === false)
        die(print_r(sqlsrv_errors(), true));

    $today = date('Y-m-d');
    $nowhour = (int)date('G');

    # get filters from search bar
    if(isset($_GET['loc']))
        $loc = trim($_GET['loc']);
    else
        $loc = "";

    if(isset($_GET['date']))
        $filterdate = trim($_GET['date']);
    else
        $filterdate = "";

    $loc_sql = str_replace("'", "''", $loc);
    $date_sql = str_replace("'", "''", $filterdate);

    # get upcoming open plays and count slots taken
    $sql = "SELECT 
                op.id, op.play_title, op.play_date, op.start_hour, op.end_hour, 
                op.target_skill_level, op.price_per_player, op.total_slots,
                c.name AS court_name, c.city, c.image_path,
                ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS slots_taken
            FROM dryve_open_plays op
            JOIN dryve_courts c ON op.court_id = c.id
            WHERE op.play_date >= '$today'";

    # filter by location or title
    if($loc != "")
    {
        $sql .= " AND (c.name LIKE '%$loc_sql%' OR c.city LIKE '%$loc_sql%' OR op.play_title LIKE '%$loc_sql%')";
    }

    # filter by date
    if($filterdate != "")
    {
        $sql .= " AND op.play_date = '$date_sql'";
    }

    $sql .= " ORDER BY op.play_date ASC, op.start_hour ASC";
    $result = sqlsrv_query($conn, $sql);

    # open play cards
    $cards = "";
    while($row = sqlsrv_fetch_array($result))
    {
        if($row['play_date']->format('Y-m-d') == $today && $row['start_hour'] <= $nowhour)
            continue;

        $id = $row['id'];
        $title = htmlspecialchars($row['play_title']);
        $courtName = htmlspecialchars($row['court_name']);
        $city = htmlspecialchars($row['city']);
        $image = $row['image_path'];
        $skill = htmlspecialchars($row['target_skill_level']);
        $price = number_format($row['price_per_player'], 2);

        $dateLabel = date('M j, Y', strtotime($row['play_date']->format('Y-m-d')));
        $startLabel = date('g:i A', strtotime($row['start_hour'] . ":00"));
        $endLabel = date('g:i A', strtotime($row['end_hour'] . ":00"));

        $totalSlots = $row['total_slots'];
        $takenSlots = $row['slots_taken'];
        $availableSlots = $totalSlots - $takenSlots;

        if($availableSlots <= 0)
        {
            $slotClass = "pill op-pill full";
            $slotLabel = "Session Full";
        }
        else
        {
            $slotClass = "pill op-pill";
            $slotLabel = "$availableSlots / $totalSlots slots left";
        }

        $cards .= "<a href='join-open-play.php?id=$id' class='book-card'>
                        <div class='image-box'>
                            <img src='$image' alt='$courtName'>
                            <div class='availability'>
                                <span class='avail-label'>$dateLabel</span>
                                <div class='chips'><span>$startLabel - $endLabel</span></div>
                            </div>
                        </div>
                        <div class='info-box'>
                            <h3>$title</h3>
                            <span class='city'>$courtName &middot; $city</span>
                            <div class='op-meta'>
                                <span class='price'>₱$price<small>/player</small></span>
                                <span class='$slotClass'>$slotLabel</span>
                            </div>
                            <span class='op-skill'>$skill</span>
                        </div>
                    </a>";
    }

    if($cards == "")
    {
        $cards = "<div class='no-results'>
                    <h2>No Open Plays scheduled right now.</h2>
                    <p>Try clearing your filters or check back later!</p>
                  </div>";
    }

    $showloc = htmlspecialchars($loc);
    $showdate = htmlspecialchars($filterdate);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Open Play</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&family=Krub:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    </head>

    <body>
        <section class="book-page">
            <?php include 'nav.php'; ?>

            <h1>Join Open Play</h1>

            <form class="filter-bar" method="get" action="open-play.php">
                <input type="text" name="loc" value="<?php echo $showloc; ?>" placeholder="Venue, city, or session title">
                <input type="date" name="date" value="<?php echo $showdate; ?>" min="<?php echo $today; ?>">
                <button type="submit">Filter</button>
                <?php if($loc != "" || $filterdate != "") { ?>
                    <a href="open-play.php" class="filter-reset">Clear</a>
                <?php } ?>
            </form>

            <div class="book-grid">
                <?php echo $cards; ?>
            </div>
        </section>
    <?php include 'footer.php'; ?>
</body>
</html>