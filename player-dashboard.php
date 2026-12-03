<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'player-only.php';

    $activepage = "player-dash";
    $playerid = (int)$_SESSION['user_id'];
    $today = date('Y-m-d');
    $nowhour = (int)date('G');

    $serverName = "rJel\SQLEXPRESS";
    $connectionOptions = [
        "Database" => "Dryve",
        "Uid" => "",
        "PWD" => ""
    ];

    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if($conn === false)
        die(print_r(sqlsrv_errors(), true));

    $message = "";
    $type = "error";

    if(isset($_GET['cancelled']))
    {
        $message = "Court booking cancelled.";
        $type = "success";
    }

    if(isset($_GET['left']))
    {
        $message = "You left the open play session.";
        $type = "success";
    }

    # cancel upcoming court booking
    if(isset($_POST['action']) && $_POST['action'] == 'cancel_booking')
    {
        $cancelid = (int)$_POST['booking_id'];

        $sql_chk = "SELECT booking_date, start_hour FROM dryve_bookings WHERE id = $cancelid AND user_id = $playerid";
        $res_chk = sqlsrv_query($conn, $sql_chk);
        $b_row = sqlsrv_fetch_array($res_chk);

        if(!$b_row)
            $message = "Booking not found.";
        else
        {
            $b_date = $b_row['booking_date']->format('Y-m-d');
            $b_hour = (int)$b_row['start_hour'];

            if($b_date < $today || ($b_date == $today && $b_hour <= $nowhour))
                $message = "Cannot cancel a booking that has already started or passed.";
            else
            {
                $del_b = sqlsrv_query($conn, "DELETE FROM dryve_bookings WHERE id = $cancelid AND user_id = $playerid");
                if($del_b === false)
                    $message = "Could not cancel the booking.";
                else
                {
                    header("Location: player-dashboard.php?cancelled=1");
                    exit;
                }
            }
        }
    }

    # leave upcoming open play session
    if(isset($_POST['action']) && $_POST['action'] == 'leave_play')
    {
        $receiptid = (int)$_POST['receipt_id'];

        $sql_opchk = "SELECT op.play_date, op.start_hour
                      FROM dryve_open_play_participants p
                      JOIN dryve_open_plays op ON p.open_play_id = op.id
                      WHERE p.id = $receiptid AND p.user_id = $playerid";
        $res_opchk = sqlsrv_query($conn, $sql_opchk);
        $op_row = sqlsrv_fetch_array($res_opchk);

        if(!$op_row)
            $message = "Session registration not found.";
        else
        {
            $p_date = $op_row['play_date']->format('Y-m-d');
            $p_hour = (int)$op_row['start_hour'];

            if($p_date < $today || ($p_date == $today && $p_hour <= $nowhour))
                $message = "Cannot leave an open play that has already started or passed.";
            else
            {
                $del_p = sqlsrv_query($conn, "DELETE FROM dryve_open_play_participants WHERE id = $receiptid AND user_id = $playerid");
                if($del_p === false)
                    $message = "Could not leave the session.";
                else
                {
                    header("Location: player-dashboard.php?left=1");
                    exit;
                }
            }
        }
    }

    # player profile info
    $sql_u = "SELECT first_name, last_name, skill_level, profile_path FROM dryve_users WHERE id = $playerid";
    $res_u = sqlsrv_query($conn, $sql_u);
    $user = sqlsrv_fetch_array($res_u);

    $firstname = htmlspecialchars($user['first_name']);
    if(!empty($user['skill_level']))
        $skill = htmlspecialchars($user['skill_level']);
    else
        $skill = "All Levels";

    if(!empty($user['profile_path']))
        $avatar = $user['profile_path'];
    else
        $avatar = "images/default-avatar.png";

    $skill_sql = str_replace("'", "''", $skill);

    # upcoming court bookings
    $sql_b = "SELECT b.id, b.booking_date, b.start_hour, b.total_price, c.id AS court_id, c.name, c.city
              FROM dryve_bookings b
              JOIN dryve_courts c ON b.court_id = c.id
              WHERE b.user_id = $playerid AND b.booking_date >= '$today'
              ORDER BY b.booking_date ASC, b.start_hour ASC";
    $res_b = sqlsrv_query($conn, $sql_b);

    $bookinglist = "";
    $upcomingbcount = 0;
    $nextevent = null;

    while($row = sqlsrv_fetch_array($res_b))
    {
        $bdate_str = $row['booking_date']->format('Y-m-d');
        $startH = (int)$row['start_hour'];
        if($bdate_str == $today && $startH <= $nowhour)
            continue;

        $upcomingbcount++;
        $bid = $row['id'];
        $cid = $row['court_id'];
        $cname = htmlspecialchars($row['name']);
        $ccity = htmlspecialchars($row['city']);
        $bookDate = $row['booking_date']->format('M j, Y');
        $endH = $startH + 1;
        $bookTime = date('g:i A', strtotime("$startH:00")) . " - " . date('g:i A', strtotime("$endH:00"));
        $price = number_format((float)$row['total_price'], 2);

        if($nextevent == null)
        {
            $nextevent = [
                'sort' => $bdate_str . sprintf("%02d", $startH),
                'badge' => 'Court Reservation',
                'title' => $cname,
                'meta' => "$ccity &middot; $bookDate &middot; $bookTime",
                'link' => "court.php?id=$cid",
                'btn' => 'View Court'
            ];
        }

        $bookinglist .= "<li>
                            <div>
                                <strong>$cname</strong>
                                <small>$ccity &middot; $bookDate &middot; $bookTime &middot; Receipt #$bid</small>
                            </div>
                            <div class='booking-actions'>
                                <span class='p-meta'>₱$price</span>
                                <form action='player-dashboard.php' method='post' onsubmit=\"return confirm('Cancel this court booking?');\">
                                    <input type='hidden' name='action' value='cancel_booking'>
                                    <input type='hidden' name='booking_id' value='$bid'>
                                    <button type='submit' class='pill-btn'>Cancel</button>
                                </form>
                            </div>
                         </li>";
    }

    if($bookinglist == "")
        $bookinglist = "<li><small>No upcoming court bookings. <a href='book.php' class='auth-link'>Book a court</a></small></li>";

    # upcoming joined open plays
    $sql_op = "SELECT p.id AS receipt_id, p.slots_reserved, p.total_price,
                      op.id AS open_play_id, op.play_title, op.play_date, op.start_hour, op.end_hour,
                      c.name AS court_name, c.city
               FROM dryve_open_play_participants p
               JOIN dryve_open_plays op ON p.open_play_id = op.id
               JOIN dryve_courts c ON op.court_id = c.id
               WHERE p.user_id = $playerid AND op.play_date >= '$today'
               ORDER BY op.play_date ASC, op.start_hour ASC";
    $res_op = sqlsrv_query($conn, $sql_op);

    $playlist = "";
    $upcomingopcount = 0;

    while($row = sqlsrv_fetch_array($res_op))
    {
        $pdate_str = $row['play_date']->format('Y-m-d');
        $startH = (int)$row['start_hour'];
        $endH = (int)$row['end_hour'];
        if($pdate_str == $today && $endH <= $nowhour)
            continue;

        $upcomingopcount++;
        $rid = $row['receipt_id'];
        $opid = $row['open_play_id'];
        $title = htmlspecialchars($row['play_title']);
        $cname = htmlspecialchars($row['court_name']);
        $ccity = htmlspecialchars($row['city']);
        $shortDate = $row['play_date']->format('M j, Y');
        $timeRange = date('g:i A', strtotime("$startH:00")) . " - " . date('g:i A', strtotime("$endH:00"));
        $slots = (int)$row['slots_reserved'];
        if($slots > 1)
            $slotLabel = "$slots slots";
        else
            $slotLabel = "1 slot";
        $total = number_format((float)$row['total_price'], 2);

        $sortkey = $pdate_str . sprintf("%02d", $startH);
        if($nextevent == null || $sortkey < $nextevent['sort'])
        {
            $nextevent = [
                'sort' => $sortkey,
                'badge' => 'Open Play Session',
                'title' => $title,
                'meta' => "$cname ($ccity) &middot; $shortDate &middot; $timeRange",
                'link' => "join-open-play.php?id=$opid",
                'btn' => 'Session Details'
            ];
        }

        $leavebtn = "";
        if($pdate_str > $today || ($pdate_str == $today && $startH > $nowhour))
        {
            $leavebtn = "<form action='player-dashboard.php' method='post' onsubmit=\"return confirm('Leave this open play session?');\">
                             <input type='hidden' name='action' value='leave_play'>
                             <input type='hidden' name='receipt_id' value='$rid'>
                             <button type='submit' class='pill-btn'>Leave</button>
                         </form>";
        }

        $playlist .= "<li>
                        <div>
                            <strong>$title</strong>
                            <small>$cname &middot; $shortDate &middot; $timeRange &middot; $slotLabel</small>
                        </div>
                        <div class='booking-actions'>
                            <span class='p-meta'>₱$total</span>
                            $leavebtn
                        </div>
                      </li>";
    }

    if($playlist == "")
        $playlist = "<li><small>No upcoming open plays joined. <a href='open-play.php' class='auth-link'>Browse open plays</a></small></li>";

    # total games played
    $sql_pastb = "SELECT COUNT(*) AS n FROM dryve_bookings WHERE user_id = $playerid AND booking_date < '$today'";
    $pastb = (int)sqlsrv_fetch_array(sqlsrv_query($conn, $sql_pastb))['n'];

    $sql_pastop = "SELECT COUNT(*) AS n FROM dryve_open_play_participants p JOIN dryve_open_plays op ON p.open_play_id = op.id WHERE p.user_id = $playerid AND op.play_date < '$today'";
    $pastop = (int)sqlsrv_fetch_array(sqlsrv_query($conn, $sql_pastop))['n'];
    $completedgames = $pastb + $pastop;

    # recommended open plays matching player skill level
    $sql_rec = "SELECT TOP 3 op.id, op.play_title, op.play_date, op.start_hour, op.end_hour, op.target_skill_level, op.price_per_player, op.total_slots,
                       c.name AS court_name, c.city,
                       ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS slots_taken
                FROM dryve_open_plays op
                JOIN dryve_courts c ON op.court_id = c.id
                WHERE op.play_date >= '$today'
                  AND (op.target_skill_level = '$skill_sql' OR op.target_skill_level = 'All Levels')
                  AND op.id NOT IN (SELECT open_play_id FROM dryve_open_play_participants WHERE user_id = $playerid)
                ORDER BY op.play_date ASC, op.start_hour ASC";
    $res_rec = sqlsrv_query($conn, $sql_rec);

    $reccards = "";
    while($rec = sqlsrv_fetch_array($res_rec))
    {
        $rdate = $rec['play_date']->format('Y-m-d');
        if($rdate == $today && (int)$rec['start_hour'] <= $nowhour)
            continue;

        $left = (int)$rec['total_slots'] - (int)$rec['slots_taken'];
        if($left <= 0)
            continue;

        $rid = $rec['id'];
        $rtitle = htmlspecialchars($rec['play_title']);
        $rcourt = htmlspecialchars($rec['court_name']);
        $rcity = htmlspecialchars($rec['city']);
        $rskill = htmlspecialchars($rec['target_skill_level']);
        $rprice = number_format((float)$rec['price_per_player']);
        $rday = $rec['play_date']->format('M j');
        $rtime = date('g A', strtotime($rec['start_hour'] . ":00"));

        $reccards .= "<a href='join-open-play.php?id=$rid' class='plr-rec-card'>
                          <div class='d-flex justify-content-between align-items-center mb-2'>
                              <span class='pill'>$rskill</span>
                              <span class='plr-rec-date'>$rday &middot; $rtime</span>
                          </div>
                          <strong>$rtitle</strong>
                          <small><i class='fa-solid fa-location-dot me-1'></i>$rcourt, $rcity</small>
                          <div class='plr-rec-foot'>
                              <span>₱$rprice / player</span>
                              <span>$left slots left &rarr;</span>
                          </div>
                      </a>";
    }

    if($reccards == "")
        $reccards = "<p class='delete-note'>No open play recommendations right now. <a href='open-play.php' class='auth-link'>View all sessions</a></p>";

    $messagebox = "";
    if($message != "")
        $messagebox = "<div class='auth-message $type'><p>$message</p></div>";
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Player Dashboard</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,700;1,9..144,900&family=IBM+Plex+Sans+Condensed:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </head>

    <body class="plr-page">
        <section class="plr-hero-band">
            <?php include 'nav.php'; ?>

            <div class="plr-wrap">
                <div class="plr-welcome-grid">
                    <div class="plr-welcome-text">
                        <h1>Ready to Play, <?php echo $firstname; ?>?</h1>
                        <p>Track your upcoming court reservations, manage open play slots, and jump into matches near you.</p>

                        <div class="plr-quick-actions">
                            <a href="book.php" class="cp-btn cp-btn-main"><i class="fa-solid fa-calendar-plus me-2"></i>Book a Court</a>
                            <a href="open-play.php" class="cp-btn cp-btn-ghost"><i class="fa-solid fa-users me-2"></i>Join Open Play</a>
                            <a href="profile.php" class="cp-btn cp-btn-ghost"><i class="fa-solid fa-user-pen me-2"></i>Edit Profile</a>
                        </div>
                    </div>

                    <div class="plr-next-card">
                        <?php if($nextevent != null) { ?>
                            <span class="plr-next-badge"><i class="fa-solid fa-bolt me-1"></i>Up Next &middot; <?php echo $nextevent['badge']; ?></span>
                            <h3><?php echo $nextevent['title']; ?></h3>
                            <p><?php echo $nextevent['meta']; ?></p>
                            <a href="<?php echo $nextevent['link']; ?>" class="cp-btn cp-btn-solid mt-3"><?php echo $nextevent['btn']; ?> &rarr;</a>
                        <?php } else { ?>
                            <span class="plr-next-badge"><i class="fa-regular fa-calendar me-1"></i>No Games Scheduled</span>
                            <h3>Your Court is Waiting</h3>
                            <p>You don't have any upcoming bookings or open plays yet. Reserve a court or join a session today.</p>
                            <a href="book.php" class="cp-btn cp-btn-solid mt-3">Find a Court &rarr;</a>
                        <?php } ?>
                    </div>
                </div>

                <div class="plr-stats-strip">
                    <div class="plr-stat">
                        <span class="plr-stat-num"><?php echo $upcomingbcount; ?></span>
                        <span class="plr-stat-lbl">Court Bookings</span>
                    </div>
                    <div class="plr-stat">
                        <span class="plr-stat-num"><?php echo $upcomingopcount; ?></span>
                        <span class="plr-stat-lbl">Joined Open Plays</span>
                    </div>
                    <div class="plr-stat">
                        <span class="plr-stat-num"><?php echo $completedgames; ?></span>
                        <span class="plr-stat-lbl">Games Completed</span>
                    </div>
                    <div class="plr-stat">
                        <span class="plr-stat-num"><?php echo $skill; ?></span>
                        <span class="plr-stat-lbl">Skill Division</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="plr-body">
            <div class="plr-wrap">
                <?php echo $messagebox; ?>

                <div class="plr-two-col">
                    <div class="p-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="mb-0">Upcoming Court Bookings</h2>
                            <a href="book.php" class="auth-link">+ Book Court</a>
                        </div>
                        <ul class="p-list">
                            <?php echo $bookinglist; ?>
                        </ul>
                    </div>

                    <div class="p-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="mb-0">Open Play Sessions</h2>
                            <a href="open-play.php" class="auth-link">+ Join Session</a>
                        </div>
                        <ul class="p-list">
                            <?php echo $playlist; ?>
                        </ul>
                    </div>
                </div>

                <div class="p-card mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">Recommended Open Plays for <?php echo $skill; ?></h2>
                        <a href="open-play.php" class="auth-link">See All &rarr;</a>
                    </div>
                    <div class="plr-rec-grid">
                        <?php echo $reccards; ?>
                    </div>
                </div>
            </div>
        </section>

        <?php include 'footer.php'; ?>
    </body>
</html>