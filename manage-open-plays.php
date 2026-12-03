<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'manager-only.php';
    require 'time-options.php';
    require 'slot-conflict.php';
    require 'days-helper.php';

    $activepage = "open-play";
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

    # create new open play session
    if(isset($_POST['create_play']))
    {
        $courtid = (int)$_POST['court_id'];
        $title = trim($_POST['play_title']);
        $date = $_POST['play_date'];
        $starthour = (int)$_POST['start_hour'];
        $endhour = (int)$_POST['end_hour'];
        $skill = trim($_POST['target_skill_level']);
        $price = (float)$_POST['price_per_player'];
        $slots = (int)$_POST['total_slots'];

        if(!isset($courts[$courtid]))
            $message = "Please select one of your courts.";
        else if($title == "" || $date == "" || $skill == "")
            $message = "Please fill in all fields.";
        else if($date < $today || ($date == $today && $starthour <= $nowhour))
            $message = "Open play must be scheduled in the future.";
        else if($starthour >= $endhour)
            $message = "End hour must be later than start hour.";
        else if($slots < 2 || $price < 0)
            $message = "Set at least 2 slots and a valid player fee.";
        else
        {
            $cinfo = $courts[$courtid];
            if(!empty($cinfo['open_days']))
                $alloweddays = explode(',', $cinfo['open_days']);
            else
                $alloweddays = ['1','2','3','4','5','6','7'];

            $weekday = date('N', strtotime($date));

            if(!in_array($weekday, $alloweddays))
                $message = $cinfo['name'] . " is closed on " . date('l', strtotime($date)) . "s (" . formatopendays($cinfo['open_days']) . ").";
            else if(has_slot_conflict($conn, $courtid, $date, $starthour, $endhour))
                $message = "Those hours conflict with court hours, an existing booking, blocked slot, or another open play.";
            else
            {
                $title_sql = str_replace("'", "''", $title);
                $date_sql = str_replace("'", "''", $date);
                $skill_sql = str_replace("'", "''", $skill);

                $isql = "INSERT INTO dryve_open_plays (court_id, play_title, play_date, start_hour, end_hour, target_skill_level, price_per_player, total_slots)
                         VALUES ($courtid, '$title_sql', '$date_sql', $starthour, $endhour, '$skill_sql', $price, $slots)";
                $istmt = sqlsrv_query($conn, $isql);

                if($istmt === false)
                    $message = "Could not create open play.";
                else
                {
                    $message = "Open play session created!";
                    $msgtype = "success";
                }
            }
        }
    }

    # list scheduled open plays and separate active vs finished
    $psql = "SELECT op.id, op.play_title, op.play_date, op.start_hour, op.end_hour, op.target_skill_level, op.price_per_player, op.total_slots,
                    c.name AS court_name,
                    ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS taken
             FROM dryve_open_plays op
             JOIN dryve_courts c ON op.court_id = c.id
             WHERE c.manager_id = $userid
             ORDER BY op.play_date ASC, op.start_hour ASC";
    $pres = sqlsrv_query($conn, $psql);

    $activeplaylist = "";
    $finishedplaylist = "";

    while($row = sqlsrv_fetch_array($pres))
    {
        $opid = $row['id'];
        $ptitle = htmlspecialchars($row['play_title']);
        $cname = htmlspecialchars($row['court_name']);
        $rawdate = $row['play_date']->format('Y-m-d');
        $pdate = $row['play_date']->format('M d, Y');
        $shour = (int)$row['start_hour'];
        $ehour = (int)$row['end_hour'];
        $startlbl = date('g:i A', strtotime("$shour:00"));
        $endlbl = date('g:i A', strtotime("$ehour:00"));
        $pskill = htmlspecialchars($row['target_skill_level']);
        $pprice = number_format($row['price_per_player'], 2);
        $ptaken = (int)$row['taken'];
        $ptotal = (int)$row['total_slots'];

        $isfinished = ($rawdate < $today || ($rawdate == $today && $ehour <= $nowhour));

        if($isfinished)
        {
            $finishedplaylist = "<li>
                                    <div>
                                        <strong>$ptitle &middot; $cname</strong>
                                        <small>$pdate &middot; $startlbl - $endlbl &middot; $pskill &middot; ₱$pprice/player &middot; $ptaken/$ptotal joined</small>
                                    </div>
                                    <span class='pill'>Finished</span>
                                 </li>" . $finishedplaylist;
        }
        else
        {
            $activeplaylist .= "<li>
                                    <div>
                                        <strong>$ptitle &middot; $cname</strong>
                                        <small>$pdate &middot; $startlbl - $endlbl &middot; $pskill &middot; ₱$pprice/player &middot; $ptaken/$ptotal joined</small>
                                    </div>
                                    <a href='edit-open-play.php?id=$opid' class='pill'>Manage</a>
                                </li>";
        }
    }

    if($activeplaylist == "")
        $activeplaylist = "<li><small>No upcoming or ongoing open play sessions.</small></li>";

    if($finishedplaylist == "")
        $finishedplaylist = "<li><small>No finished open play sessions yet.</small></li>";
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Open Play Sessions</title>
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
                        <i class="fa-solid fa-users"></i>
                        <span>Open Play Sessions</span>
                    </div>
                    <a href="manager-profile.php" class="mgr-user-chip">
                        <img src="<?php echo $mgravat; ?>" alt="Manager">
                        <span><?php echo $mgrname; ?></span>
                    </a>
                </header>

                <main class="mgr-content">
                    <div class="mgr-banner">
                        <div>
                            <h1>Host Open Play</h1>
                            <p>Schedule drop-in games by skill division and track player signups.</p>
                        </div>
                    </div>

                    <?php if($message != "") { ?>
                        <div class="auth-message <?php echo $msgtype; ?> mb-4"><?php echo $message; ?></div>
                    <?php } ?>

                    <div class="mgr-two-col">
                        <section class="p-card">
                            <h2>Create Open Play Session</h2>
                            <?php if(count($courts) == 0) { ?>
                                <p class="empty">Add a court first before scheduling open play.</p>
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
                                            <label>Open Play Title</label>
                                            <input type="text" name="play_title" placeholder="Open Play Title" required>
                                        </div>
                                        <div class="field">
                                            <label>Date</label>
                                            <input type="date" name="play_date" min="<?php echo $today; ?>" value="<?php echo $today; ?>" required>
                                        </div>
                                        <div class="field">
                                            <label>Target Skill Level</label>
                                            <select name="target_skill_level">
                                                <option value="All Levels">All Levels</option>
                                                <option value="Beginner">Beginner</option>
                                                <option value="Intermediate">Intermediate</option>
                                                <option value="Advanced">Advanced</option>
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Start Hour</label>
                                            <select name="start_hour">
                                                <?php echo houroptions(0, 23, 18); ?>
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>End Hour</label>
                                            <select name="end_hour">
                                                <?php echo houroptions(1, 24, 21); ?>
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Price per Player (₱)</label>
                                            <input type="number" name="price_per_player" step="0.01" min="0" value="150" required>
                                        </div>
                                        <div class="field">
                                            <label>Max Player Slots</label>
                                            <input type="number" name="total_slots" min="2" max="40" value="12" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="create_play" class="submit-btn">Publish Open Play</button>
                                </form>
                            <?php } ?>
                        </section>

                        <div class="profile-left">
                            <section class="p-card">
                                <h2>Upcoming &amp; Ongoing Open Plays</h2>
                                <ul class="p-list">
                                    <?php echo $activeplaylist; ?>
                                </ul>
                            </section>

                            <section class="p-card">
                                <h2>Finished Open Plays</h2>
                                <ul class="p-list">
                                    <?php echo $finishedplaylist; ?>
                                </ul>
                            </section>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>