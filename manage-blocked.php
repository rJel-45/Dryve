<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'manager-only.php';
    require 'time-options.php';
    require 'slot-conflict.php';
    require 'days-helper.php';

    $activepage = "blocked";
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

    # get courts owned by this manager
    $csql = "SELECT id, name, open_hour, close_hour, open_days FROM dryve_courts WHERE manager_id = $userid ORDER BY name";
    $cres = sqlsrv_query($conn, $csql);

    $courts = [];
    while($c = sqlsrv_fetch_array($cres))
    {
        $courts[$c['id']] = $c;
    }

    $message = "";
    $msgtype = "error";

    # remove blocked slot
    if(isset($_POST['unblock_slot']))
    {
        $blockid = (int)$_POST['block_id'];
        $dsql = "DELETE bl FROM dryve_blocked_slots bl
                 JOIN dryve_courts c ON bl.court_id = c.id
                 WHERE bl.id = $blockid AND c.manager_id = $userid";
        sqlsrv_query($conn, $dsql);
        $message = "Blocked hours removed.";
        $msgtype = "success";
    }

    # block hours
    if(isset($_POST['block_hours']))
    {
        $courtid = (int)$_POST['court_id'];
        $date = $_POST['block_date'];
        $starthour = (int)$_POST['start_hour'];
        $endhour = (int)$_POST['end_hour'];
        $reason = trim($_POST['reason']);

        if($reason == "")
            $reason = "Maintenance / Private Event";

        if(!isset($courts[$courtid]))
            $message = "Please select a valid court.";
        else if($date == "" || $date < $today || ($date == $today && $starthour <= $nowhour))
            $message = "Blocked hours must be scheduled in the future.";
        else if($starthour >= $endhour)
            $message = "End hour must be later than start hour.";
        else
        {
            $cinfo = $courts[$courtid];
            if(!empty($cinfo['open_days']))
                $alloweddays = explode(',', $cinfo['open_days']);
            else
                $alloweddays = ['1','2','3','4','5','6','7'];

            $weekday = date('N', strtotime($date));

            if(!in_array($weekday, $alloweddays))
                $message = $cinfo['name'] . " is already closed on " . date('l', strtotime($date)) . "s (" . formatopendays($cinfo['open_days']) . ").";
            else if(has_slot_conflict($conn, $courtid, $date, $starthour, $endhour))
                $message = "Those hours overlap with court hours, an existing booking, open play, or another block.";
            else
            {
                $date_sql = str_replace("'", "''", $date);
                $reason_sql = str_replace("'", "''", $reason);

                $isql = "INSERT INTO dryve_blocked_slots (court_id, block_date, start_hour, end_hour, reason)
                         VALUES ($courtid, '$date_sql', $starthour, $endhour, '$reason_sql')";
                $istmt = sqlsrv_query($conn, $isql);

                if($istmt === false)
                    $message = "Could not block hours.";
                else
                {
                    $message = "Hours blocked successfully!";
                    $msgtype = "success";
                }
            }
        }
    }

    # list blocked slots
    $blsql = "SELECT bl.id, bl.block_date, bl.start_hour, bl.end_hour, bl.reason, c.name AS court_name
              FROM dryve_blocked_slots bl
              JOIN dryve_courts c ON bl.court_id = c.id
              WHERE c.manager_id = $userid
              ORDER BY bl.block_date DESC, bl.start_hour DESC";
    $blres = sqlsrv_query($conn, $blsql);

    $blocklist = "";
    while($row = sqlsrv_fetch_array($blres))
    {
        $blid = $row['id'];
        $cname = htmlspecialchars($row['court_name']);
        $bdate = $row['block_date']->format('M d, Y');
        $startlbl = date('g:i A', strtotime($row['start_hour'] . ":00"));
        $endlbl = date('g:i A', strtotime($row['end_hour'] . ":00"));
        $reason = htmlspecialchars((string)$row['reason']);

        $blocklist .= "<li>
                        <div>
                            <strong>$cname &middot; $bdate ($startlbl - $endlbl)</strong>
                            <small>Reason: $reason</small>
                        </div>
                        <form method='post'>
                            <input type='hidden' name='block_id' value='$blid'>
                            <button type='submit' name='unblock_slot' class='pill-btn'>Unblock</button>
                        </form>
                       </li>";
    }

    if($blocklist == "")
        $blocklist = "<li><small>No blocked time slots scheduled.</small></li>";
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Blocked Hours</title>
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
                        <i class="fa-solid fa-ban"></i>
                        <span>Blocked Hours</span>
                    </div>
                    <a href="manager-profile.php" class="mgr-user-chip">
                        <img src="<?php echo $mgravat; ?>" alt="Manager">
                        <span><?php echo $mgrname; ?></span>
                    </a>
                </header>

                <main class="mgr-content">
                    <div class="mgr-banner">
                        <div>
                            <h1>Block Court Hours</h1>
                            <p>Reserve hours for court maintenance, tournaments, or private walk-in events.</p>
                        </div>
                    </div>

                    <?php if($message != "") { ?>
                        <div class="auth-message <?php echo $msgtype; ?> mb-4"><?php echo $message; ?></div>
                    <?php } ?>

                    <div class="mgr-two-col">
                        <section class="p-card">
                            <h2>Block a Time Window</h2>
                            <?php if(count($courts) == 0) { ?>
                                <p class="empty">Add a court first before blocking hours.</p>
                            <?php } else { ?>
                                <form method="post">
                                    <div class="form-grid">
                                        <div class="field full">
                                            <label>Court</label>
                                            <select name="court_id" required>
                                                <?php foreach($courts as $c) { ?>
                                                    <option value="<?php echo $c['id']; ?>">
                                                        <?php echo htmlspecialchars($c['name']) . " (" . formatopendays($c['open_days']) . ")"; ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                        <div class="field full">
                                            <label>Date</label>
                                            <input type="date" name="block_date" min="<?php echo $today; ?>" value="<?php echo $today; ?>" required>
                                        </div>
                                        <div class="field">
                                            <label>Start Hour</label>
                                            <select name="start_hour">
                                                <?php echo houroptions(0, 23, 8); ?>
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>End Hour</label>
                                            <select name="end_hour">
                                                <?php echo houroptions(1, 24, 12); ?>
                                            </select>
                                        </div>
                                        <div class="field full">
                                            <label>Reason</label>
                                            <input type="text" name="reason" placeholder="e.g., Resurfacing, Private Clinic, Tournament">
                                        </div>
                                    </div>
                                    <button type="submit" name="block_hours" class="submit-btn">Block Hours</button>
                                </form>
                            <?php } ?>
                        </section>

                        <section class="p-card">
                            <h2>Scheduled Blocked Slots</h2>
                            <ul class="p-list">
                                <?php echo $blocklist; ?>
                            </ul>
                        </section>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>