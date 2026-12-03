<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'days-helper.php';

    if($_SERVER['REQUEST_METHOD'] != 'POST')
    {
        header("Location: book.php");
        exit;
    }

    if(!isset($_SESSION['user_id']))
    {
        $_SESSION['login_message'] = "Please log in to book a court.";
        if(isset($_POST['court_id']))
            $cid = (int)$_POST['court_id'];
        else
            $cid = 0;
        $_SESSION['return_to'] = "court.php?id=$cid";
        header("Location: login.php");
        exit;
    }

    if($_SESSION['role'] != 'player')
    {
        header("Location: main.php");
        exit;
    }

    $userid = (int)$_SESSION['user_id'];
    if(isset($_POST['court_id']))
        $courtid = (int)$_POST['court_id'];
    else
        $courtid = 0;

    if(isset($_POST['booking_date']))
        $date = $_POST['booking_date'];
    else
        $date = "";

    if(isset($_POST['hours']) && is_array($_POST['hours']))
        $hours = $_POST['hours'];
    else
        $hours = [];

    $today = date('Y-m-d');
    $nowhour = (int)date('G');

    if($courtid <= 0 || $date < $today || count($hours) == 0)
    {
        header("Location: court.php?id=$courtid&date=$date&err=" . urlencode("Please select at least one time slot."));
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

    # get court details
    $res = sqlsrv_query($conn, "SELECT id, name, price, open_hour, close_hour, open_days FROM dryve_courts WHERE id = $courtid");
    $court = sqlsrv_fetch_array($res);

    if(!$court)
    {
        header("Location: book.php");
        exit;
    }

    # check if court is open on this weekday
    if(!empty($court['open_days']))
        $alloweddays = explode(',', $court['open_days']);
    else
        $alloweddays = ['1','2','3','4','5','6','7'];

    $weekday = date('N', strtotime($date));
    if(!in_array($weekday, $alloweddays))
    {
        header("Location: court.php?id=$courtid&date=$date&err=" . urlencode("This court is closed on " . date('l', strtotime($date)) . "s."));
        exit;
    }

    $price = (float)$court['price'];
    $openhour = (int)$court['open_hour'];
    $closehour = (int)$court['close_hour'];
    $date_sql = str_replace("'", "''", $date);

    # clean and sort selected hours
    $cleanhours = [];
    foreach($hours as $h)
    {
        $h = (int)$h;
        if($h < $openhour || $h >= $closehour)
            continue;
        if($date == $today && $h <= $nowhour)
            continue;
        $cleanhours[] = $h;
    }
    $cleanhours = array_unique($cleanhours);
    sort($cleanhours);

    if(count($cleanhours) == 0)
    {
        header("Location: court.php?id=$courtid&date=$date&err=" . urlencode("Selected hours are no longer valid."));
        exit;
    }

    # check if any selected hour is already booked, in open play, or blocked
    foreach($cleanhours as $h)
    {
        $endh = $h + 1;

        $bchk = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS n FROM dryve_bookings WHERE court_id = $courtid AND booking_date = '$date_sql' AND start_hour = $h"));
        $opchk = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS n FROM dryve_open_plays WHERE court_id = $courtid AND play_date = '$date_sql' AND start_hour < $endh AND end_hour > $h"));
        $blchk = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS n FROM dryve_blocked_slots WHERE court_id = $courtid AND block_date = '$date_sql' AND start_hour < $endh AND end_hour > $h"));

        if((int)$bchk['n'] > 0 || (int)$opchk['n'] > 0 || (int)$blchk['n'] > 0)
        {
            header("Location: court.php?id=$courtid&date=$date&err=" . urlencode("One or more selected slots were just taken. Please pick again."));
            exit;
        }
    }

    # save each booked hour
    foreach($cleanhours as $h)
    {
        $ins = "INSERT INTO dryve_bookings (user_id, court_id, booking_date, start_hour, total_price)
                VALUES ($userid, $courtid, '$date_sql', $h, $price)";
        $stmt = sqlsrv_query($conn, $ins);
        if($stmt === false)
        {
            header("Location: court.php?id=$courtid&date=$date&err=" . urlencode("Could not complete booking. Please try again."));
            exit;
        }
    }

    header("Location: player-dashboard.php");
    exit;
?>