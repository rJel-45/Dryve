<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'manager-only.php';

    $activepage = "bookings";
    $userid = (int)$_SESSION['user_id'];
    $mgrname = htmlspecialchars($_SESSION['user_name']);

    if(!empty($_SESSION['profile_path']))
        $mgravat = $_SESSION['profile_path'];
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

    $message = "";
    $msgtype = "error";

    # cancel player booking
    if(isset($_POST['cancel_booking']))
    {
        $bid = (int)$_POST['booking_id'];
        $dsql = "DELETE b FROM dryve_bookings b
                 JOIN dryve_courts c ON b.court_id = c.id
                 WHERE b.id = $bid AND c.manager_id = $userid";
        $dstmt = sqlsrv_query($conn, $dsql);
        if($dstmt)
        {
            $message = "Booking #$bid has been cancelled.";
            $msgtype = "success";
        }
    }

    # list manager courts for filter dropdown
    $cres = sqlsrv_query($conn, "SELECT id, name FROM dryve_courts WHERE manager_id = $userid ORDER BY name");
    $courts = [];
    while($c = sqlsrv_fetch_array($cres))
    {
        $courts[] = $c;
    }

    if(isset($_GET['court']))
        $filtercourt = (int)$_GET['court'];
    else
        $filtercourt = 0;

    if(isset($_GET['when']))
        $filterwhen = $_GET['when'];
    else
        $filterwhen = "upcoming";

    $bsql = "SELECT b.id, b.booking_date, b.start_hour, b.total_price,
                    c.name AS court_name,
                    u.first_name, u.last_name, u.phone
             FROM dryve_bookings b
             JOIN dryve_courts c ON b.court_id = c.id
             JOIN dryve_users u ON b.user_id = u.id
             WHERE c.manager_id = $userid";

    if($filtercourt > 0)
    {
        $bsql .= " AND c.id = $filtercourt";
    }

    if($filterwhen == "upcoming")
    {
        $bsql .= " AND (b.booking_date > '$today' OR (b.booking_date = '$today' AND b.start_hour >= $nowhour))
                   ORDER BY b.booking_date ASC, b.start_hour ASC";
    }
    else if($filterwhen == "past")
    {
        $bsql .= " AND (b.booking_date < '$today' OR (b.booking_date = '$today' AND b.start_hour < $nowhour))
                   ORDER BY b.booking_date DESC, b.start_hour DESC";
    }
    else
    {
        $bsql .= " ORDER BY b.booking_date DESC, b.start_hour DESC";
    }

    $bres = sqlsrv_query($conn, $bsql);

    $rows = "";
    while($row = sqlsrv_fetch_array($bres))
    {
        $bid = $row['id'];
        $cname = htmlspecialchars($row['court_name']);
        $pname = htmlspecialchars($row['first_name'] . " " . $row['last_name']);
        $pphone = htmlspecialchars((string)$row['phone']);
        $bdate = $row['booking_date']->format('M d, Y');
        $rawdate = $row['booking_date']->format('Y-m-d');
        $shour = (int)$row['start_hour'];
        $ehour = $shour + 1;
        $timelbl = date('g:i A', strtotime("$shour:00")) . " - " . date('g:i A', strtotime("$ehour:00"));
        $price = number_format($row['total_price'], 2);

        $isupcoming = ($rawdate > $today || ($rawdate == $today && $shour >= $nowhour));

        if($isupcoming)
        {
            $action = "<form method='post' onsubmit=\"return confirm('Cancel this player booking?');\">
                           <input type='hidden' name='booking_id' value='$bid'>
                           <button type='submit' name='cancel_booking' class='pill-btn'>Cancel</button>
                       </form>";
        }
        else
            $action = "<span class='pill'>Completed</span>";

        $rows .= "<li>
                    <div>
                        <strong>$cname &middot; $bdate ($timelbl)</strong>
                        <small>Player: $pname ($pphone) &middot; ₱$price &middot; Receipt #$bid</small>
                    </div>
                    <div class='booking-actions'>$action</div>
                  </li>";
    }

    if($rows == "")
        $rows = "<li><small>No bookings match your current filter.</small></li>";
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Manage Bookings</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
    </head>
    <body>
        <div class="mgr-shell">
            <?php include 'manager-sidebar.php'; ?>

            <div class="mgr-main">
                <header class="mgr-topbar">
                    <div class="mgr-topbar-title">
                        <i class="fa-solid fa-calendar-check"></i>
                        <span>Bookings</span>
                    </div>
                    <a href="manager-profile.php" class="mgr-user-chip">
                        <img src="<?php echo $mgravat; ?>" alt="Manager">
                        <span><?php echo $mgrname; ?></span>
                    </a>
                </header>

                <main class="mgr-content">
                    <div class="mgr-banner">
                        <div>
                            <h1>Court Reservations</h1>
                            <p>View incoming player reservations, contact details, and booking receipts.</p>
                        </div>
                    </div>

                    <?php if($message != "") { ?>
                        <div class="auth-message <?php echo $msgtype; ?> mb-4"><?php echo $message; ?></div>
                    <?php } ?>

                    <form method="get" class="filter-bar">
                        <select name="court">
                            <option value="0">All Courts</option>
                            <?php foreach($courts as $c) { ?>
                                <option value="<?php echo $c['id']; ?>" <?php if($filtercourt == $c['id']) echo "selected"; ?>>
                                    <?php echo htmlspecialchars($c['name']); ?>
                                </option>
                            <?php } ?>
                        </select>
                        <select name="when">
                            <option value="upcoming" <?php if($filterwhen == 'upcoming') echo 'selected'; ?>>Upcoming</option>
                            <option value="past" <?php if($filterwhen == 'past') echo 'selected'; ?>>Past</option>
                            <option value="all" <?php if($filterwhen == 'all') echo 'selected'; ?>>All</option>
                        </select>
                        <button type="submit">Filter</button>
                    </form>

                    <section class="p-card">
                        <h2>Reservations List</h2>
                        <ul class="p-list">
                            <?php echo $rows; ?>
                        </ul>
                    </section>
                </main>
            </div>
        </div>
    </body>
</html>