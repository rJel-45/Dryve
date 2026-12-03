<?php
    session_start();

    date_default_timezone_set('Asia/Manila');

    # user check
    if(isset($_SESSION['role']) && $_SESSION['role'] == 'manager')
    {
        header("Location: manager-dashboard.php");
        exit;
    }

    if(isset($_SESSION['role']) && $_SESSION['role'] == 'player')
    {
        header("Location: player-dashboard.php");
        exit;
    }

    # no role = guest
    if(isset($_SESSION['role']))
        $role = $_SESSION['role'];
    else
        $role = 'guest';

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
    $hour = (int)date('G');

    # featured courts section
    $sql = "SELECT TOP 5 id, name, city, price, image_path FROM dryve_courts ORDER BY ID";
    $result = sqlsrv_query($conn, $sql);

    $featured = "";
    $count = 0;
    while($row = sqlsrv_fetch_array($result))
    {
        $id = $row['id'];
        $name = htmlspecialchars($row['name']);
        $city = htmlspecialchars($row['city']);
        $price = number_format(htmlspecialchars($row['price']));
        $image_path = $row['image_path'];

        if($count == 0)
            $class = "court-card large";
        else
            $class = "court-card";

        $chips = "<span class='book-chip'>Book &rarr;</span>";

        $featured .= "<a href='court.php?id=$id' class='$class'>
                        <img src='$image_path' alt='$name'>
                        <div class='availability'>
                            <div class='chips'>$chips</div>
                        </div>
                        <div class='court-text'>
                            <h3>$name</h3>
                            <span class='court-city'>$city</span>
                            <span class='court-price'>₱$price<small>/hr</small></span>
                        </div>
                    </a>";
        $count++;
    }

    # open play strip
    $sql_op = "SELECT op.id, op.play_title, op.play_date, op.start_hour, op.price_per_player, op.total_slots,
                      c.name AS court_name, c.city,
                      ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS slots_taken
               FROM dryve_open_plays op
               JOIN dryve_courts c ON op.court_id = c.id
               WHERE op.play_date >= '$today'
               ORDER BY op.play_date ASC, op.start_hour ASC";
    $res_op = sqlsrv_query($conn, $sql_op);

    $openplay_items = "";
    $op_count = 0;
    while($op = sqlsrv_fetch_array($res_op))
    {
        $op_date = $op['play_date']->format('Y-m-d');
        if($op_date == $today && (int)$op['start_hour'] <= $hour)
            continue;

        $op_id = $op['id'];
        $op_time = date('g A', strtotime($op['start_hour'] . ":00"));
        if($op_date > $today)
            $op_time = $op['play_date']->format('M j') . " · " . $op_time;

        $op_court = htmlspecialchars($op['court_name']);
        $op_city = htmlspecialchars($op['city']);
        $op_price = number_format((float)$op['price_per_player']);
        $op_left = (int)$op['total_slots'] - (int)$op['slots_taken'];

        if($op_left > 0)
            $op_slot_text = "$op_left slots left";
        else
            $op_slot_text = "Full";

        $openplay_items .= "<li>
                                <a href='join-open-play.php?id=$op_id' class='slot-link'>
                                    <span class='slot-time'>$op_time</span>
                                    <strong>$op_court</strong>
                                    <small>$op_city &middot; ₱$op_price &middot; $op_slot_text</small>
                                </a>
                            </li>";
        $op_count++;
        if($op_count == 4)
            break;
    }

    if($openplay_items == "")
    {
        $openplay_items = "<li>
                                <span class='slot-time'>No Sessions</span>
                                <strong>No open Plays Scheduled</strong>
                                <small>Check Back Soon or Browse Courts Above.</small>
                           </li>";
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dryve: Court Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="extra-styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&family=Krub:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <section class="header">
        <?php include 'nav.php'; ?>

        <div class="hero">
            <div class="text-box">
                <span class="eyebrow">Pickleball Courts &amp; Open Play</span>
                <h1>Book a Court.</h1>
                <h1>Dryve the Game.</h1>
                <p>Book a pickleball court in minutes or join in today's open play. Anywhere near you.</p>
                
                <?php if($role != 'manager') { ?>
                <form class="search-bar" action="book.php" method="get">
                    <span class="search-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </span>
                    <input type="text" name="loc" placeholder="Search Location or Court" class="search-input" required>
                    <button type="submit" class="search-submit">Find Courts<span class="arrow">&rarr;</span></button>
                </form>
                <?php } ?>
            </div>

            <div class="featured">
                <h2 class="featured-title">Featured Courts</h2>

                <div class="featured-grid">
                    <?php echo $featured; ?>
                </div>
            </div>
        </div>

        <div class="open-play">
            <div class="panel-head">
                <span class="panel-title"><span class="dot"></span>Upcoming Open Play/s</span>
                <a href="open-play.php" class="panel-link">See All →</a>
            </div>
            <ul class="slot-row">
                <?php echo $openplay_items; ?>
            </ul>
        </div>
    </section>

    <?php if($role == 'guest') { ?>
        <section class="features">
            <div class="features-inner">
                <span class="features-eyebrow">For players, clubs and venues</span>
                <h2>Book. Join. Organize.<br><span>All in one place.</span></h2>

                <ol class="steps">
                    <li class="step active">
                        <span class="step-num"><i class="fa-solid fa-calendar-check me-1"></i>01</span>
                        <h3>Book a court</h3>
                        <p>Browse verified pickleball courts near you, check live hourly availability, and lock in your court reservation in seconds.</p>
                    </li>

                    <li class="step">
                        <span class="step-num"><i class="fa-solid fa-users me-1"></i>02</span>
                        <h3>Join a game</h3>
                        <p>Looking for a match? Jump into scheduled open play sessions matched to your skill level and reserve slots for you and your friends.</p>
                    </li>

                    <li class="step">
                        <span class="step-num"><i class="fa-solid fa-building-user me-1"></i>03</span>
                        <h3>Host open play</h3>
                        <p>List courts, organize open play rosters, and track court bookings from one dashboard.</p>
                    </li>
                </ol>

                <a href="book.php" class="features-btn">Explore Courts <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
        </section>
    <?php } ?>

    <?php include 'footer.php'; ?>
</body>
</html>