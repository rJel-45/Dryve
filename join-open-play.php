<?php
    session_start();
    date_default_timezone_set('Asia/Manila');

    $activepage = "open-play";

    if(isset($_GET['id']))
        $opid = (int)$_GET['id'];
    else if(isset($_POST['open_play_id']))
        $opid = (int)$_POST['open_play_id'];
    else
        $opid = 0;

    if($opid <= 0)
    {
        header("Location: open-play.php");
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

    $today = date('Y-m-d');
    $nowhour = (int)date('G');

    # get open play session details
    $sql = "SELECT op.id, op.play_title, op.play_date, op.start_hour, op.end_hour,
                   op.target_skill_level, op.price_per_player, op.total_slots,
                   c.id AS court_id, c.name AS court_name, c.city, c.address,
                   ISNULL((SELECT SUM(slots_reserved) FROM dryve_open_play_participants WHERE open_play_id = op.id), 0) AS slots_taken
            FROM dryve_open_plays op
            JOIN dryve_courts c ON op.court_id = c.id
            WHERE op.id = $opid";
    $res = sqlsrv_query($conn, $sql);
    $op = sqlsrv_fetch_array($res);

    if(!$op)
    {
        header("Location: open-play.php");
        exit;
    }

    $title = htmlspecialchars($op['play_title']);
    $courtname = htmlspecialchars($op['court_name']);
    $city = htmlspecialchars($op['city']);
    $address = htmlspecialchars($op['address']);
    $skill = htmlspecialchars($op['target_skill_level']);
    $price = (float)$op['price_per_player'];
    $pricelbl = number_format($price, 2);

    $pdate = $op['play_date']->format('Y-m-d');
    $datelbl = $op['play_date']->format('F j, Y');
    $starth = (int)$op['start_hour'];
    $endh = (int)$op['end_hour'];
    $timelbl = date('g:i A', strtotime("$starth:00")) . " - " . date('g:i A', strtotime("$endh:00"));

    $totalslots = (int)$op['total_slots'];
    $takenslots = (int)$op['slots_taken'];
    $availableslots = $totalslots - $takenslots;

    $isexpired = ($pdate < $today || ($pdate == $today && $starth <= $nowhour));

    $message = "";
    $type = "error";

    # handle join form submit
    if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_play']))
    {
        if(!isset($_SESSION['user_id']))
        {
            $_SESSION['login_message'] = "Please log in as a player to join open play.";
            $_SESSION['return_to'] = "join-open-play.php?id=$opid";
            header("Location: login.php");
            exit;
        }

        if($_SESSION['role'] != 'player')
            $message = "Only player accounts can join open play sessions.";
        else if($isexpired)
            $message = "This open play session has already started or ended.";
        else
        {
            $userid = (int)$_SESSION['user_id'];
            $slots = (int)$_POST['slots_reserved'];

            # check if player already joined
            $chk = sqlsrv_query($conn, "SELECT id FROM dryve_open_play_participants WHERE open_play_id = $opid AND user_id = $userid");
            $already = sqlsrv_fetch_array($chk);

            if($already)
                $message = "You already joined this session.";
            else if($slots < 1 || $slots > $availableslots)
                $message = "Please choose a valid number of slots.";
            else
            {
                $totalprice = $slots * $price;
                $ins = "INSERT INTO dryve_open_play_participants (open_play_id, user_id, slots_reserved, total_price)
                        VALUES ($opid, $userid, $slots, $totalprice)";
                $stmt = sqlsrv_query($conn, $ins);

                if($stmt === false)
                    $message = "Could not reserve your slots. Please try again.";
                else
                {
                    header("Location: player-dashboard.php");
                    exit;
                }
            }
        }
    }

    # list players who already joined
    $psql = "SELECT p.slots_reserved, u.first_name, u.last_name
             FROM dryve_open_play_participants p
             JOIN dryve_users u ON p.user_id = u.id
             WHERE p.open_play_id = $opid
             ORDER BY p.id ASC";
    $pres = sqlsrv_query($conn, $psql);

    $roster = "";
    while($prow = sqlsrv_fetch_array($pres))
    {
        $pname = htmlspecialchars($prow['first_name'] . " " . $prow['last_name']);
        $pslots = (int)$prow['slots_reserved'];
        if($pslots > 1)
            $pslotlbl = "$pslots slots";
        else
            $pslotlbl = "1 slot";

        $roster .= "<li>
                        <div><strong>$pname</strong></div>
                        <span class='pill'>$pslotlbl</span>
                    </li>";
    }

    if($roster == "")
        $roster = "<li><small>No players have joined yet. Be the first!</small></li>";

    $messagebox = "";
    if($message != "")
        $messagebox = "<div class='auth-message $type'><p>$message</p></div>";
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: <?php echo $title; ?></title>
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

            <div class="page-header page-header-short">
                <div class="page-title">
                    <span class="eyebrow">Open Play Session</span>
                    <h1><?php echo $title; ?></h1>
                    <p><?php echo $courtname; ?> &middot; <?php echo $address; ?>, <?php echo $city; ?></p>
                </div>
            </div>

            <div class="form-section join-section">
                <div class="form-card form-card-split">
                    <div>
                        <fieldset class="join-fieldset">
                            <legend><span>1</span> Session Details</legend>
                            <div class="session-summary">
                                <div class="summary-row">
                                    <span class="summary-label">Date</span>
                                    <span class="summary-value"><?php echo $datelbl; ?></span>
                                </div>
                                <div class="summary-row">
                                    <span class="summary-label">Time</span>
                                    <span class="summary-value"><?php echo $timelbl; ?></span>
                                </div>
                                <div class="summary-row">
                                    <span class="summary-label">Skill Level</span>
                                    <span class="summary-value"><?php echo $skill; ?></span>
                                </div>
                                <div class="summary-row">
                                    <span class="summary-label">Rate per Player</span>
                                    <span class="summary-value">₱<?php echo $pricelbl; ?></span>
                                </div>
                                <div class="summary-row">
                                    <span class="summary-label">Slots Available</span>
                                    <span class="summary-value"><?php echo $availableslots; ?> / <?php echo $totalslots; ?></span>
                                </div>
                            </div>
                        </fieldset>

                        <?php echo $messagebox; ?>

                        <?php if($isexpired) { ?>
                            <div class="auth-message error"><p>This session has already started or ended.</p></div>
                        <?php } else if($availableslots <= 0) { ?>
                            <div class="auth-message error"><p>This session is already full.</p></div>
                        <?php } else { ?>
                            <form method="post" action="join-open-play.php">
                                <input type="hidden" name="open_play_id" value="<?php echo $opid; ?>">

                                <div class="field join-field">
                                    <label for="slots_reserved">How many slots do you want to reserve?</label>
                                    <select id="slots_reserved" name="slots_reserved" required>
                                        <?php
                                            $maxpick = min(4, $availableslots);
                                            for($s = 1; $s <= $maxpick; $s++)
                                            {
                                                $sub = number_format($s * $price, 2);
                                                if($s == 1)
                                                    $lbl = "1 Slot (₱$sub)";
                                                else
                                                    $lbl = "$s Slots (₱$sub)";
                                                echo "<option value='$s'>$lbl</option>";
                                            }
                                        ?>
                                    </select>
                                </div>

                                <button type="submit" name="join_play" class="submit-btn">Join Session</button>
                            </form>
                        <?php } ?>
                    </div>

                    <div>
                        <fieldset class="join-fieldset">
                            <legend><span>2</span> Players Joined (<?php echo $takenslots; ?>)</legend>
                            <ul class="p-list">
                                <?php echo $roster; ?>
                            </ul>
                        </fieldset>
                    </div>
                </div>
            </div>
        </section>

        <?php include 'footer.php'; ?>
    </body>
</html>