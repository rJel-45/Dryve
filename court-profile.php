<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'days-helper.php';

    $activepage = "book";

    if(isset($_GET['id']))
        $id = (int)$_GET['id'];
    else
        $id = 0;

    if($id <= 0)
    {
        header("Location: book.php");
        exit;
    }

    $serverName = "rJel\SQLEXPRESS";
    $connectionOptions = [
        "Database" => "Dryve",
        "Uid" => "",
        "PWD" => ""
    ];

    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if($conn === false)
        die(print_r(sqlsrv_errors(), true));

    # get court and manager info
    $sql = "SELECT c.id, c.name, c.city, c.address, c.price, c.image_path, c.logo_path, c.open_hour, c.close_hour, c.open_days,
                   u.first_name, u.last_name, u.phone, u.profile_path
            FROM dryve_courts c
            LEFT JOIN dryve_users u ON c.manager_id = u.id
            WHERE c.id = $id";
    $res = sqlsrv_query($conn, $sql);
    $court = sqlsrv_fetch_array($res);

    if(!$court)
    {
        header("Location: book.php");
        exit;
    }

    $name = htmlspecialchars($court['name']);
    $city = htmlspecialchars($court['city']);
    $address = htmlspecialchars($court['address']);
    $price = number_format((float)$court['price'], 2);
    $image = $court['image_path'];
    $openlbl = date('g:i A', strtotime($court['open_hour'] . ":00"));
    if($court['close_hour'] == 24)
        $closelbl = "12:00 AM";
    else
        $closelbl = date('g:i A', strtotime($court['close_hour'] . ":00"));
    $dayslbl = formatopendays($court['open_days']);

    $host = htmlspecialchars(trim((string)$court['first_name'] . " " . (string)$court['last_name']));
    if($host == "")
        $host = "Venue Manager";
    $phone = htmlspecialchars((string)$court['phone']);

    if(!empty($court['logo_path']))
        $logohtml = "<img src='" . $court['logo_path'] . "' alt='$name' class='cp-logo'>";
    else
        $logohtml = "<div class='cp-logo cp-initial'>" . strtoupper(substr($court['name'], 0, 1)) . "</div>";

    if(!empty($court['profile_path']))
        $hostavatar = $court['profile_path'];
    else
        $hostavatar = "images/default-avatar.png";

    $hostavatarhtml = "<img src='$hostavatar' alt='$host' class='cp-logo'>";

    # upcoming open plays at this court
    $today = date('Y-m-d');
    $nowhour = (int)date('G');

    $opsql = "SELECT op.id, op.play_title, op.play_date, op.start_hour, op.end_hour, op.target_skill_level, op.price_per_player, op.total_slots,
                     ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS taken
              FROM dryve_open_plays op
              WHERE op.court_id = $id AND op.play_date >= '$today'
              ORDER BY op.play_date ASC, op.start_hour ASC";
    $opres = sqlsrv_query($conn, $opsql);

    $oplist = "";
    while($op = sqlsrv_fetch_array($opres))
    {
        $pdate = $op['play_date']->format('Y-m-d');
        if($pdate == $today && (int)$op['start_hour'] <= $nowhour)
            continue;

        $opid = $op['id'];
        $optitle = htmlspecialchars($op['play_title']);
        $opday = $op['play_date']->format('M j, Y');
        $optime = date('g:i A', strtotime($op['start_hour'] . ":00")) . " - " . date('g:i A', strtotime($op['end_hour'] . ":00"));
        $opskill = htmlspecialchars($op['target_skill_level']);
        $opprice = number_format((float)$op['price_per_player'], 2);
        $left = (int)$op['total_slots'] - (int)$op['taken'];

        if($left > 0)
            $leftlbl = "$left slots left";
        else
            $leftlbl = "Full";

        $oplist .= "<li>
                        <div>
                            <strong>$optitle</strong>
                            <small>$opday &middot; $optime &middot; $opskill &middot; ₱$opprice ($leftlbl)</small>
                        </div>
                        <a href='join-open-play.php?id=$opid' class='pill'>Join</a>
                    </li>";
    }

    if($oplist == "")
        $oplist = "<li><small>No upcoming open plays scheduled at this court.</small></li>";

    $mapquery = urlencode($court['name'] . ", " . $court['address'] . ", " . $court['city']);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: <?php echo $name; ?></title>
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

            <div class="cp-hero" style="background-image: url('<?php echo $image; ?>');">
                <div class="cp-hero-inner">
                    <?php echo $logohtml; ?>
                    <div class="cp-hero-text">
                        <h1><?php echo $name; ?></h1>
                        <p class="cp-meta"><?php echo $address; ?>, <?php echo $city; ?></p>
                        <p class="cp-about">Open <?php echo $dayslbl; ?> &middot; <?php echo $openlbl; ?> to <?php echo $closelbl; ?> &middot; ₱<?php echo $price; ?>/hr</p>
                        <div class="cp-actions">
                            <a href="court.php?id=<?php echo $id; ?>" class="cp-btn cp-btn-main">Book This Court</a>
                            <a href="book.php" class="cp-btn cp-btn-ghost">All Courts</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="manage-grid">
                <div class="p-card">
                    <h2>Upcoming Open Plays Here</h2>
                    <ul class="p-list">
                        <?php echo $oplist; ?>
                    </ul>
                </div>

                <div class="profile-left">
                    <div class="p-card">
                        <h2>Venue Location</h2>
                        <a href="https://www.google.com/maps/search/?api=1&query=<?php echo $mapquery; ?>" target="_blank" class="cp-place">
                            <span class="cp-place-icon"><i class="fa-solid fa-location-dot"></i></span>
                            <div>
                                <strong><?php echo $address; ?></strong>
                                <small><?php echo $city; ?> &middot; Open in Google Maps</small>
                            </div>
                            <span class="cp-place-go">&rsaquo;</span>
                        </a>
                    </div>

                    <div class="p-card">
                        <h2>Hosted By</h2>
                        <div class="host-card">
                            <?php echo $hostavatarhtml; ?>
                            <div>
                                <strong><?php echo $host; ?></strong>
                                <small><?php if($phone != "") echo "Contact: $phone"; else echo "Verified Venue Manager"; ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php include 'footer.php'; ?>
    </body>
</html>