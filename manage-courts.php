<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'manager-only.php';
    require 'time-options.php';
    require 'days-helper.php';

    $activepage = "courts";
    $userid = (int)$_SESSION['user_id'];
    $mgrname = htmlspecialchars($_SESSION['user_name']);

    if(!empty($_SESSION['profile_path']))
        $mgravat = $_SESSION['profile_path'];
    else
        $mgravat = "images/default-avatar.png";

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
    $selecteddays = ['1','2','3','4','5','6','7'];

    # add new court
    if(isset($_POST['add_court']))
    {
        $name = trim($_POST['name']);
        $city = trim($_POST['city']);
        $address = trim($_POST['address']);
        $price = (float)$_POST['price'];
        $openhour = (int)$_POST['open_hour'];
        $closehour = (int)$_POST['close_hour'];

        if(isset($_POST['open_days']) && is_array($_POST['open_days']))
            $selecteddays = $_POST['open_days'];
        else
            $selecteddays = [];

        $opendays = sanitizeopendays($selecteddays);

        if($name == "" || $city == "" || $address == "" || $price <= 0)
            $message = "Please fill in all court fields and set a valid hourly rate.";
        else if($openhour >= $closehour)
            $message = "Closing hour must be later than the opening hour.";
        else if($opendays == "")
            $message = "Please select at least one day of the week when the court is open.";
        else if(!isset($_FILES['court_image']) || $_FILES['court_image']['error'] != 0)
            $message = "Please upload a cover photo for the court.";
        else
        {
            $ext = strtolower(pathinfo($_FILES['court_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if(!in_array($ext, $allowed))
                $message = "Only JPG, PNG, or WEBP images are allowed.";
            else
            {
                if(!is_dir("uploads/courts"))
                    mkdir("uploads/courts", 0777, true);

                $imgpath = "uploads/courts/" . time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $_FILES['court_image']['name']);
                move_uploaded_file($_FILES['court_image']['tmp_name'], $imgpath);

                $logopath_sql = "NULL";
                if(isset($_FILES['court_logo']) && $_FILES['court_logo']['error'] == 0)
                {
                    $lext = strtolower(pathinfo($_FILES['court_logo']['name'], PATHINFO_EXTENSION));
                    if(in_array($lext, $allowed))
                    {
                        $logopath = "uploads/courts/logo_" . time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $_FILES['court_logo']['name']);
                        move_uploaded_file($_FILES['court_logo']['tmp_name'], $logopath);
                        $logopath_sql = "'" . str_replace("'", "''", $logopath) . "'";
                    }
                }

                $name_sql = str_replace("'", "''", $name);
                $city_sql = str_replace("'", "''", $city);
                $addr_sql = str_replace("'", "''", $address);
                $img_sql = str_replace("'", "''", $imgpath);
                $days_sql = str_replace("'", "''", $opendays);

                $sql = "INSERT INTO dryve_courts (manager_id, name, city, address, price, image_path, logo_path, open_hour, close_hour, open_days)
                        VALUES ($userid, '$name_sql', '$city_sql', '$addr_sql', $price, '$img_sql', $logopath_sql, $openhour, $closehour, '$days_sql')";
                $stmt = sqlsrv_query($conn, $sql);

                if($stmt === false)
                    $message = "Could not add court. Please try again.";
                else
                {
                    $message = "Court added successfully!";
                    $msgtype = "success";
                    $selecteddays = ['1','2','3','4','5','6','7'];
                }
            }
        }
    }

    # list manager courts
    $sql = "SELECT id, name, city, address, price, image_path, open_hour, close_hour, open_days
            FROM dryve_courts
            WHERE manager_id = $userid
            ORDER BY id DESC";
    $result = sqlsrv_query($conn, $sql);

    $courtcards = "";
    while($row = sqlsrv_fetch_array($result))
    {
        $cid = $row['id'];
        $cname = htmlspecialchars($row['name']);
        $ccity = htmlspecialchars($row['city']);
        $caddr = htmlspecialchars($row['address']);
        $cprice = number_format($row['price'], 2);
        $cimg = $row['image_path'];
        $openlbl = date('g:i A', strtotime($row['open_hour'] . ":00"));
        if($row['close_hour'] == 24)
            $closelbl = "12:00 AM";
        else
            $closelbl = date('g:i A', strtotime($row['close_hour'] . ":00"));
        $dayslbl = formatopendays($row['open_days']);

        $courtcards .= "<div class='mgr-court-item'>
                            <img src='$cimg' alt='$cname'>
                            <div class='mgr-court-body'>
                                <strong>$cname</strong>
                                <small>$ccity &middot; $caddr</small>
                                <small>$dayslbl &middot; $openlbl - $closelbl</small>
                                <div class='mgr-court-foot'>
                                    <span class='mgr-price'>₱$cprice/hr</span>
                                    <div class='mgr-court-btns'>
                                        <a href='court-profile.php?id=$cid' class='pill'>View</a>
                                        <a href='edit-court.php?id=$cid' class='pill'>Edit</a>
                                    </div>
                                </div>
                            </div>
                        </div>";
    }

    if($courtcards == "")
        $courtcards = "<p class='empty'>You haven't added any courts yet.</p>";
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: My Courts</title>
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
                        <i class="fa-solid fa-table-tennis-paddle-ball"></i>
                        <span>My Courts</span>
                    </div>
                    <a href="manager-profile.php" class="mgr-user-chip">
                        <img src="<?php echo $mgravat; ?>" alt="Manager">
                        <span><?php echo $mgrname; ?></span>
                    </a>
                </header>

                <main class="mgr-content">
                    <div class="mgr-banner">
                        <div>
                            <h1>Manage Your Courts</h1>
                            <p>Add new pickleball venues, set operating days and hours, and customize venue branding.</p>
                        </div>
                    </div>

                    <?php if($message != "") { ?>
                        <div class="auth-message <?php echo $msgtype; ?> mb-4"><?php echo $message; ?></div>
                    <?php } ?>

                    <div class="mgr-two-col">
                        <section class="p-card">
                            <h2>Add a New Court</h2>
                            <form method="post" enctype="multipart/form-data">
                                <div class="form-grid">
                                    <div class="field">
                                        <label>Court Name</label>
                                        <input type="text" name="name" placeholder="Court Name" required>
                                    </div>
                                    <div class="field">
                                        <label>City</label>
                                        <input type="text" name="city" placeholder="City" required>
                                    </div>
                                    <div class="field full">
                                        <label>Street Address</label>
                                        <input type="text" name="address" placeholder="Full venue street address" required>
                                    </div>
                                    <div class="field">
                                        <label>Opens At</label>
                                        <select name="open_hour">
                                            <?php echo houroptions(0, 23, 6); ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Closes At</label>
                                        <select name="close_hour">
                                            <?php echo houroptions(1, 24, 22); ?>
                                        </select>
                                    </div>
                                    <div class="field full">
                                        <label>Hourly Rate (₱)</label>
                                        <input type="number" name="price" step="0.01" min="1" placeholder="350.00" required>
                                    </div>
                                    <div class="field full">
                                        <label>Days Open</label>
                                        <?php echo daycheckboxes($selecteddays); ?>
                                    </div>
                                    <div class="field">
                                        <label>Court Cover Photo</label>
                                        <input type="file" name="court_image" accept="image/*" required>
                                    </div>
                                    <div class="field">
                                        <label>Court Logo / Avatar (Optional)</label>
                                        <input type="file" name="court_logo" accept="image/*">
                                    </div>
                                </div>
                                <button type="submit" name="add_court" class="submit-btn">Add Court</button>
                            </form>
                        </section>

                        <section class="p-card">
                            <h2>Your Listed Courts</h2>
                            <div class="mgr-courts-grid">
                                <?php echo $courtcards; ?>
                            </div>
                        </section>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>