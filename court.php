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

    # get court details
    $sql = "SELECT id, name, city, address, price, image_path, logo_path, open_hour, close_hour, open_days, manager_id
            FROM dryve_courts
            WHERE id = $id";
    $result = sqlsrv_query($conn, $sql);
    $court = sqlsrv_fetch_array($result);

    if(!$court)
    {
        header("Location: book.php");
        exit;
    }

    $today = date('Y-m-d');
    $nowhour = (int)date('G');

    if(isset($_GET['date']) && $_GET['date'] >= $today)
        $selecteddate = $_GET['date'];
    else
        $selecteddate = $today;

    $date_sql = str_replace("'", "''", $selecteddate);

    $name = htmlspecialchars($court['name']);
    $city = htmlspecialchars($court['city']);
    $address = htmlspecialchars($court['address']);
    $price = number_format((float)$court['price'], 2);
    $image = $court['image_path'];
    $openhour = (int)$court['open_hour'];
    $closehour = (int)$court['close_hour'];
    $dayslabel = formatopendays($court['open_days']);

    # check if court is open on selected day of week
    if(!empty($court['open_days']))
        $alloweddays = explode(',', $court['open_days']);
    else
        $alloweddays = ['1','2','3','4','5','6','7'];

    $weekday = date('N', strtotime($selecteddate));
    $isclosedday = !in_array($weekday, $alloweddays);

    # get booked hours for this date
    $takenhours = [];
    $res_b = sqlsrv_query($conn, "SELECT start_hour FROM dryve_bookings WHERE court_id = $id AND booking_date = '$date_sql'");
    while($b = sqlsrv_fetch_array($res_b))
    {
        $takenhours[(int)$b['start_hour']] = true;
    }

    # get open play hours for this date
    $res_op = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM dryve_open_plays WHERE court_id = $id AND play_date = '$date_sql'");
    while($op = sqlsrv_fetch_array($res_op))
    {
        for($h = (int)$op['start_hour']; $h < (int)$op['end_hour']; $h++)
        {
            $takenhours[$h] = true;
        }
    }

    # get blocked hours for this date
    $res_bl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM dryve_blocked_slots WHERE court_id = $id AND block_date = '$date_sql'");
    while($bl = sqlsrv_fetch_array($res_bl))
    {
        for($h = (int)$bl['start_hour']; $h < (int)$bl['end_hour']; $h++)
        {
            $takenhours[$h] = true;
        }
    }

    # build hourly slot checkboxes
    $slotshtml = "";
    $availcount = 0;

    if(!$isclosedday)
    {
        for($h = $openhour; $h < $closehour; $h++)
        {
            $startlbl = date('g:i A', strtotime("$h:00"));
            $endh = $h + 1;
            $endlbl = date('g:i A', strtotime("$endh:00"));

            $ispast = ($selecteddate == $today && $h <= $nowhour);
            $istaken = isset($takenhours[$h]);

            if($ispast || $istaken)
            {
                $slotshtml .= "<label class='slot'>
                                    <input type='checkbox' disabled>
                                    <span>$startlbl - $endlbl</span>
                               </label>";
            }
            else
            {
                $availcount++;
                $slotshtml .= "<label class='slot'>
                                    <input type='checkbox' name='hours[]' value='$h'>
                                    <span>$startlbl - $endlbl</span>
                               </label>";
            }
        }
    }

    if(!empty($court['logo_path']))
        $logohtml = "<img src='" . $court['logo_path'] . "' alt='$name' class='cp-logo'>";
    else
        $logohtml = "<div class='cp-logo cp-initial'>" . strtoupper(substr($court['name'], 0, 1)) . "</div>";

    $errorbox = "";
    if(isset($_GET['err']))
    {
        $errorbox = "<div class='auth-message error'><p>" . htmlspecialchars($_GET['err']) . "</p></div>";
    }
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

            <h1 class="court-title"><?php echo $name; ?></h1>

            <div class="court-layout">
                <div class="court-detail">
                    <div class="image-box">
                        <img src="<?php echo $image; ?>" alt="<?php echo $name; ?>">
                    </div>
                    <div class="info-box">
                        <h3><?php echo $name; ?></h3>
                        <span class="price">₱<?php echo $price; ?><small>/hr</small></span>
                        <span class="city"><?php echo $address; ?>, <?php echo $city; ?> &middot; Open <?php echo $dayslabel; ?></span>
                    </div>

                    <a href="court-profile.php?id=<?php echo $id; ?>" class="host-card">
                        <?php echo $logohtml; ?>
                        <div>
                            <strong><?php echo $name; ?></strong>
                            <small>View full venue profile &amp; schedule</small>
                        </div>
                        <span class="host-arrow">&rsaquo;</span>
                    </a>
                </div>

                <div class="court-form">
                    <?php echo $errorbox; ?>

                    <form class="date-form" method="get" action="court.php">
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <input type="date" name="date" value="<?php echo $selecteddate; ?>" min="<?php echo $today; ?>">
                        <button type="submit">Check Date</button>
                    </form>

                    <?php if($isclosedday) { ?>
                        <div class="auth-message error">
                            <p>This court is closed on <?php echo date('l', strtotime($selecteddate)); ?>s. Open days: <?php echo $dayslabel; ?>.</p>
                        </div>
                    <?php } else { ?>
                        <form class="booking-form" method="post" action="confirm-booking.php">
                            <input type="hidden" name="court_id" value="<?php echo $id; ?>">
                            <input type="hidden" name="booking_date" value="<?php echo $selecteddate; ?>">

                            <div class="time-grid">
                                <?php echo $slotshtml; ?>
                            </div>

                            <?php if($availcount == 0) { ?>
                                <p class="form-note">No available hours left on this date.</p>
                            <?php } else if(isset($_SESSION['role']) && $_SESSION['role'] == 'manager') { ?>
                                <p class="form-note">Venue managers cannot book courts as players.</p>
                            <?php } else { ?>
                                <button type="submit" class="submit-btn">Reserve Selected Hours</button>
                                <p class="form-note">Select one or more hours above to book.</p>
                            <?php } ?>
                        </form>
                    <?php } ?>
                </div>
            </div>
        </section>

        <?php include 'footer.php'; ?>
    </body>
</html>