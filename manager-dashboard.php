<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'manager-only.php';
    require 'days-helper.php';

    $activepage = "home";
    $managerid = (int)$_SESSION['user_id'];
    $mgrname = htmlspecialchars($_SESSION['user_name']);

    if(!empty($_SESSION['profile_path']))
        $mgravat = $_SESSION['profile_path'];
    else if(!empty($_SESSION['avatar_path']))
        $mgravat = $_SESSION['avatar_path'];
    else
        $mgravat = "images/default-avatar.png";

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

    # get all courts owned by this manager
    $sql_courts = "SELECT id, name, city, address, price, image_path, open_hour, close_hour, open_days
                   FROM dryve_courts
                   WHERE manager_id = $managerid
                   ORDER BY id ASC";
    $res_courts = sqlsrv_query($conn, $sql_courts);

    $courtcards = "";
    $courtcount = 0;

    while($c = sqlsrv_fetch_array($res_courts))
    {
        $courtcount++;
        $cid = $c['id'];
        $cname = htmlspecialchars($c['name']);
        $ccity = htmlspecialchars($c['city']);
        $cprice = number_format($c['price']);
        $cimg = $c['image_path'];
        $cdays = formatopendays($c['open_days']);
        $chours = date('g A', strtotime($c['open_hour'] . ":00")) . " - " . date('g A', strtotime($c['close_hour'] . ":00"));

        $courtcards .= "<div class='mgr-court-item'>
                            <img src='$cimg' alt='$cname'>
                            <div class='mgr-court-body'>
                                <strong>$cname</strong>
                                <small><i class='fa-solid fa-location-dot me-1'></i>$ccity &middot; $cdays &middot; $chours</small>
                                <div class='mgr-court-foot'>
                                    <span class='mgr-price'>₱$cprice/hr</span>
                                    <div class='mgr-court-btns'>
                                        <a href='edit-court.php?id=$cid' class='pill'>Edit</a>
                                        <a href='court-profile.php?id=$cid' class='pill'>Public</a>
                                    </div>
                                </div>
                            </div>
                        </div>";
    }

    if($courtcards == "")
        $courtcards = "<p class='delete-note'>You haven't added any courts yet. <a href='manage-courts.php' class='auth-link'>Add your first court</a></p>";

    # total booking revenue and upcoming count
    $sql_rev = "SELECT ISNULL(SUM(b.total_price), 0) AS rev,
                       ISNULL(SUM(CASE WHEN b.booking_date >= '$today' THEN 1 ELSE 0 END), 0) AS upcoming_cnt
                FROM dryve_bookings b
                JOIN dryve_courts c ON b.court_id = c.id
                WHERE c.manager_id = $managerid";
    $res_rev = sqlsrv_query($conn, $sql_rev);
    $stat_b = sqlsrv_fetch_array($res_rev);
    $totalrev = number_format((float)$stat_b['rev']);
    $upcomingcnt = (int)$stat_b['upcoming_cnt'];

    # upcoming open plays count
    $sql_opcnt = "SELECT COUNT(*) AS n
                  FROM dryve_open_plays op
                  JOIN dryve_courts c ON op.court_id = c.id
                  WHERE c.manager_id = $managerid AND op.play_date >= '$today'";
    $res_opcnt = sqlsrv_query($conn, $sql_opcnt);
    $opcnt = (int)sqlsrv_fetch_array($res_opcnt)['n'];

    # next bookings across all courts
    $sql3 = "SELECT b.booking_date, b.start_hour, b.total_price,
                    c.name AS court_name,
                    u.first_name, u.last_name
             FROM dryve_bookings b
             JOIN dryve_courts c ON b.court_id = c.id
             JOIN dryve_users u ON b.user_id = u.id
             WHERE c.manager_id = $managerid AND b.booking_date >= '$today'
             ORDER BY b.booking_date ASC, b.start_hour ASC";
    $result3 = sqlsrv_query($conn, $sql3);

    $nextbookings = "";
    $shown = 0;

    while($row = sqlsrv_fetch_array($result3))
    {
        $istoday = ($row['booking_date']->format('Y-m-d') == $today);
        if($istoday && $row['start_hour'] < $nowhour)
            continue;

        $player = htmlspecialchars($row['first_name'] . " " . $row['last_name']);
        $cname = htmlspecialchars($row['court_name']);
        $date = $row['booking_date']->format('M j');
        $time = date('g A', strtotime($row['start_hour'] . ":00"));
        $price = number_format((float)$row['total_price']);

        $nextbookings .= "<li>
                            <div>
                                <strong>$player</strong>
                                <small>$cname &middot; $date &middot; $time</small>
                            </div>
                            <span class='p-meta'>₱$price</span>
                          </li>";
        $shown++;
        if($shown == 5)
            break;
    }

    if($nextbookings == "")
        $nextbookings = "<li><small>No upcoming bookings.</small></li>";

    # next open plays across all courts
    $sql4 = "SELECT op.id, op.play_title, op.play_date, op.start_hour, op.end_hour, op.total_slots,
                    c.name AS court_name,
                    ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS slots_taken
             FROM dryve_open_plays op
             JOIN dryve_courts c ON op.court_id = c.id
             WHERE c.manager_id = $managerid AND op.play_date >= '$today'
             ORDER BY op.play_date ASC, op.start_hour ASC";
    $result4 = sqlsrv_query($conn, $sql4);

    $nextplays = "";
    $shownplays = 0;

    while($row = sqlsrv_fetch_array($result4))
    {
        $istoday = ($row['play_date']->format('Y-m-d') == $today);
        if($istoday && $row['end_hour'] <= $nowhour)
            continue;

        $id = $row['id'];
        $ptitle = htmlspecialchars($row['play_title']);
        $cname = htmlspecialchars($row['court_name']);
        $pdate = $row['play_date']->format('M j');
        $ptime = date('g A', strtotime($row['start_hour'] . ":00"));
        $pslots = $row['slots_taken'] . " / " . $row['total_slots'];

        $nextplays .= "<li>
                         <div>
                             <strong>$ptitle</strong>
                             <small>$cname &middot; $pdate &middot; $ptime &middot; $pslots slots</small>
                         </div>
                         <a href='edit-open-play.php?id=$id' class='pill'>Manage</a>
                       </li>";
        $shownplays++;
        if($shownplays == 5)
            break;
    }

    if($nextplays == "")
        $nextplays = "<li><small>No upcoming open plays.</small></li>";
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Venue Dashboard</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,700;1,9..144,900&family=IBM+Plex+Sans+Condensed:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </head>

    <body class="mgr-shell">
        <?php include 'manager-sidebar.php'; ?>

        <div class="mgr-main">
            <header class="mgr-topbar">
                <div class="mgr-topbar-title">
                    <i class="fa-solid fa-table-cells-large"></i>
                    <span>Dashboard</span>
                </div>
                <a href="manager-profile.php" class="mgr-user-chip">
                    <img src="<?php echo $mgravat; ?>" alt="Avatar">
                    <span><?php echo $mgrname; ?></span>
                </a>
            </header>

            <main class="mgr-content">
                <div class="mgr-banner">
                    <div>
                        <h1>Welcome Back, <?php echo $mgrname; ?>!</h1>
                        <p>You manage <strong><?php echo $courtcount; ?></strong> court(s) with <strong><?php echo $upcomingcnt; ?></strong> upcoming bookings.</p>
                    </div>
                    <a href="manage-courts.php" class="cp-btn cp-btn-main"><i class="fa-solid fa-plus me-2"></i>Add Court</a>
                </div>

                <div class="mgr-kpi-grid">
                    <div class="mgr-kpi">
                        <div>
                            <span class="mgr-kpi-label">Active Courts</span>
                            <strong class="mgr-kpi-val"><?php echo $courtcount; ?></strong>
                        </div>
                        <span class="mgr-kpi-icon"><i class="fa-solid fa-table-tennis-paddle-ball"></i></span>
                    </div>
                    <div class="mgr-kpi">
                        <div>
                            <span class="mgr-kpi-label">Booking Revenue</span>
                            <strong class="mgr-kpi-val">₱<?php echo $totalrev; ?></strong>
                        </div>
                        <span class="mgr-kpi-icon"><i class="fa-solid fa-peso-sign"></i></span>
                    </div>
                    <div class="mgr-kpi">
                        <div>
                            <span class="mgr-kpi-label">Upcoming Bookings</span>
                            <strong class="mgr-kpi-val"><?php echo $upcomingcnt; ?></strong>
                        </div>
                        <span class="mgr-kpi-icon"><i class="fa-solid fa-calendar-check"></i></span>
                    </div>
                    <div class="mgr-kpi">
                        <div>
                            <span class="mgr-kpi-label">Scheduled Open Plays</span>
                            <strong class="mgr-kpi-val"><?php echo $opcnt; ?></strong>
                        </div>
                        <span class="mgr-kpi-icon"><i class="fa-solid fa-users"></i></span>
                    </div>
                </div>

                <div class="p-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">Your courts</h2>
                        <a href="manage-courts.php" class="auth-link">Manage All &rarr;</a>
                    </div>
                    <div class="mgr-courts-grid">
                        <?php echo $courtcards; ?>
                    </div>
                </div>

                <div class="mgr-two-col">
                    <div class="p-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="mb-0">Next Bookings</h2>
                            <a href="manage-bookings.php" class="auth-link">View All &rarr;</a>
                        </div>
                        <ul class="p-list">
                            <?php echo $nextbookings; ?>
                        </ul>
                    </div>

                    <div class="p-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="mb-0">Next Open Plays</h2>
                            <a href="manage-open-plays.php" class="auth-link">View All &rarr;</a>
                        </div>
                        <ul class="p-list">
                            <?php echo $nextplays; ?>
                        </ul>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>