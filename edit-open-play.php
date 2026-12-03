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

    if(isset($_GET['id']))
        $opid = (int)$_GET['id'];
    else
        $opid = 0;

    $sql = "SELECT op.*, c.name AS court_name, c.open_days,
                   ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS taken
            FROM dryve_open_plays op
            JOIN dryve_courts c ON op.court_id = c.id
            WHERE op.id = $opid AND c.manager_id = $userid";
    $stmt = sqlsrv_query($conn, $sql);
    $op = sqlsrv_fetch_array($stmt);

    if(!$op)
    {
        header("Location: manage-open-plays.php");
        exit;
    }

    $message = "";
    $msgtype = "error";

    # remove player from open play
    if(isset($_POST['remove_participant']))
    {
        $pid = (int)$_POST['participant_id'];
        sqlsrv_query($conn, "DELETE FROM dryve_open_play_participants WHERE id = $pid AND open_play_id = $opid");
        $message = "Player removed from roster.";
        $msgtype = "success";
    }

    # cancel entire open play session
    if(isset($_POST['cancel_play']))
    {
        if(!isset($_POST['confirm_cancel']))
            $message = "Please check the confirmation box before cancelling.";
        else
        {
            sqlsrv_query($conn, "DELETE FROM dryve_open_play_participants WHERE open_play_id = $opid");
            sqlsrv_query($conn, "DELETE FROM dryve_open_plays WHERE id = $opid");
            header("Location: manage-open-plays.php");
            exit;
        }
    }

    # update open play session
    if(isset($_POST['save_play']))
    {
        $title = trim($_POST['play_title']);
        $date = $_POST['play_date'];
        $starthour = (int)$_POST['start_hour'];
        $endhour = (int)$_POST['end_hour'];
        $skill = trim($_POST['target_skill_level']);
        $price = (float)$_POST['price_per_player'];
        $slots = (int)$_POST['total_slots'];

        $trow = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT ISNULL(SUM(slots_reserved), 0) AS taken FROM dryve_open_play_participants WHERE open_play_id = $opid"));
        $taken = (int)$trow['taken'];

        if(!empty($op['open_days']))
            $alloweddays = explode(',', $op['open_days']);
        else
            $alloweddays = ['1','2','3','4','5','6','7'];

        $weekday = date('N', strtotime($date));

        if($title == "" || $date == "")
            $message = "Please fill in all fields.";
        else if($date < $today || ($date == $today && $starthour <= $nowhour))
            $message = "Session date/time must be in the future.";
        else if($starthour >= $endhour)
            $message = "End hour must be later than start hour.";
        else if($slots < max(2, $taken))
            $message = "Max slots cannot be less than currently joined players ($taken).";
        else if(!in_array($weekday, $alloweddays))
            $message = $op['court_name'] . " is closed on " . date('l', strtotime($date)) . "s (" . formatopendays($op['open_days']) . ").";
        else if(has_slot_conflict($conn, $op['court_id'], $date, $starthour, $endhour, $opid))
            $message = "Those hours conflict with court hours or another schedule.";
        else
        {
            $title_sql = str_replace("'", "''", $title);
            $date_sql = str_replace("'", "''", $date);
            $skill_sql = str_replace("'", "''", $skill);

            $usql = "UPDATE dryve_open_plays
                     SET play_title = '$title_sql', play_date = '$date_sql', start_hour = $starthour, end_hour = $endhour,
                         target_skill_level = '$skill_sql', price_per_player = $price, total_slots = $slots
                     WHERE id = $opid";
            $ustmt = sqlsrv_query($conn, $usql);

            if($ustmt === false)
                $message = "Could not update open play.";
            else
            {
                $message = "Open play updated!";
                $msgtype = "success";
            }
        }
    }

    # reload latest details and player roster
    $op = sqlsrv_fetch_array(sqlsrv_query($conn, $sql));
    $curdate = $op['play_date']->format('Y-m-d');

    $rsql = "SELECT p.id, p.slots_reserved, p.total_price, u.first_name, u.last_name, u.phone
             FROM dryve_open_play_participants p
             JOIN dryve_users u ON p.user_id = u.id
             WHERE p.open_play_id = $opid
             ORDER BY p.id ASC";
    $rres = sqlsrv_query($conn, $rsql);

    $roster = "";
    while($r = sqlsrv_fetch_array($rres))
    {
        $pid = $r['id'];
        $pname = htmlspecialchars($r['first_name'] . " " . $r['last_name']);
        $pphone = htmlspecialchars((string)$r['phone']);
        $pslots = (int)$r['slots_reserved'];
        $pamt = number_format($r['total_price'], 2);

        $roster .= "<li>
                        <div>
                            <strong>$pname ($pslots slot/s)</strong>
                            <small>$pphone &middot; ₱$pamt</small>
                        </div>
                        <form method='post'>
                            <input type='hidden' name='participant_id' value='$pid'>
                            <button type='submit' name='remove_participant' class='pill-btn'>Remove</button>
                        </form>
                    </li>";
    }

    if($roster == "")
        $roster = "<li><small>No players have joined this session yet.</small></li>";
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Manage Open Play</title>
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
                        <span>Manage Open Play</span>
                    </div>
                    <a href="manager-profile.php" class="mgr-user-chip">
                        <img src="<?php echo $mgravat; ?>" alt="Manager">
                        <span><?php echo $mgrname; ?></span>
                    </a>
                </header>

                <main class="mgr-content">
                    <div class="mgr-banner">
                        <div>
                            <h1><?php echo htmlspecialchars($op['play_title']); ?></h1>
                            <p><?php echo htmlspecialchars($op['court_name']); ?> &middot; <?php echo (int)$op['taken'] . " / " . (int)$op['total_slots']; ?> slots filled</p>
                        </div>
                        <a href="manage-open-plays.php" class="cp-btn cp-btn-ghost">&larr; All Sessions</a>
                    </div>

                    <?php if($message != "") { ?>
                        <div class="auth-message <?php echo $msgtype; ?> mb-4"><?php echo $message; ?></div>
                    <?php } ?>

                    <div class="mgr-two-col">
                        <section class="p-card">
                            <h2>Edit Session Details</h2>
                            <form method="post">
                                <div class="form-grid">
                                    <div class="field full">
                                        <label>Session Title</label>
                                        <input type="text" name="play_title" value="<?php echo htmlspecialchars($op['play_title']); ?>" required>
                                    </div>
                                    <div class="field">
                                        <label>Date</label>
                                        <input type="date" name="play_date" value="<?php echo $curdate; ?>" required>
                                    </div>
                                    <div class="field">
                                        <label>Target Skill Level</label>
                                        <select name="target_skill_level">
                                            <?php
                                                $levels = ['All Levels', 'Beginner', 'Intermediate', 'Advanced'];
                                                foreach($levels as $lvl)
                                                {
                                                    if($op['target_skill_level'] == $lvl)
                                                        $sel = "selected";
                                                    else
                                                        $sel = "";
                                                    echo "<option value='$lvl' $sel>$lvl</option>";
                                                }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Start Hour</label>
                                        <select name="start_hour">
                                            <?php echo houroptions(0, 23, $op['start_hour']); ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>End Hour</label>
                                        <select name="end_hour">
                                            <?php echo houroptions(1, 24, $op['end_hour']); ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Price per Player (₱)</label>
                                        <input type="number" name="price_per_player" step="0.01" min="0" value="<?php echo $op['price_per_player']; ?>" required>
                                    </div>
                                    <div class="field">
                                        <label>Max Player Slots</label>
                                        <input type="number" name="total_slots" min="2" max="40" value="<?php echo $op['total_slots']; ?>" required>
                                    </div>
                                </div>
                                <button type="submit" name="save_play" class="submit-btn">Save Changes</button>
                            </form>

                            <hr class="my-4">
                            <form method="post">
                                <label class="agree">
                                    <input type="checkbox" name="confirm_cancel">
                                    <span>Confirm cancellation of this open play session</span>
                                </label>
                                <button type="submit" name="cancel_play" class="danger-btn">Cancel Open Play</button>
                            </form>
                        </section>

                        <section class="p-card">
                            <h2>Joined Players Roster</h2>
                            <ul class="p-list">
                                <?php echo $roster; ?>
                            </ul>
                        </section>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>