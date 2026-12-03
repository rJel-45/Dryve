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

    if(isset($_GET['id']))
        $courtid = (int)$_GET['id'];
    else
        $courtid = 0;

    $sql = "SELECT * FROM dryve_courts WHERE id = $courtid AND manager_id = $userid";
    $stmt = sqlsrv_query($conn, $sql);
    $court = sqlsrv_fetch_array($stmt);

    if(!$court)
    {
        header("Location: manage-courts.php");
        exit;
    }

    $message = "";
    $msgtype = "error";

    # delete court
    if(isset($_POST['delete_court']))
    {
        if(!isset($_POST['confirm_delete']))
            $message = "Please check the confirmation box before deleting this court.";
        else
        {
            sqlsrv_query($conn, "DELETE FROM dryve_open_play_participants WHERE open_play_id IN (SELECT id FROM dryve_open_plays WHERE court_id = $courtid)");
            sqlsrv_query($conn, "DELETE FROM dryve_open_plays WHERE court_id = $courtid");
            sqlsrv_query($conn, "DELETE FROM dryve_blocked_slots WHERE court_id = $courtid");
            sqlsrv_query($conn, "DELETE FROM dryve_bookings WHERE court_id = $courtid");
            sqlsrv_query($conn, "DELETE FROM dryve_courts WHERE id = $courtid AND manager_id = $userid");

            header("Location: manage-courts.php");
            exit;
        }
    }

    # save court edits
    if(isset($_POST['save_court']))
    {
        $name = trim($_POST['name']);
        $city = trim($_POST['city']);
        $address = trim($_POST['address']);
        $price = (float)$_POST['price'];
        $openhour = (int)$_POST['open_hour'];
        $closehour = (int)$_POST['close_hour'];

        if(isset($_POST['open_days']) && is_array($_POST['open_days']))
            $rawdays = $_POST['open_days'];
        else
            $rawdays = [];

        $opendays = sanitizeopendays($rawdays);

        if($name == "" || $city == "" || $address == "" || $price <= 0)
            $message = "Please fill in all fields and set a valid price.";
        else if($openhour >= $closehour)
            $message = "Closing hour must be after opening hour.";
        else if($opendays == "")
            $message = "Please select at least one day of the week when the court is open.";
        else
        {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $imgpath = $court['image_path'];
            $logopath = $court['logo_path'];

            if(isset($_FILES['court_image']) && $_FILES['court_image']['error'] == 0)
            {
                $ext = strtolower(pathinfo($_FILES['court_image']['name'], PATHINFO_EXTENSION));
                if(in_array($ext, $allowed))
                {
                    if(!is_dir("uploads/courts"))
                        mkdir("uploads/courts", 0777, true);
                    $imgpath = "uploads/courts/" . time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $_FILES['court_image']['name']);
                    move_uploaded_file($_FILES['court_image']['tmp_name'], $imgpath);
                }
            }

            if(isset($_FILES['court_logo']) && $_FILES['court_logo']['error'] == 0)
            {
                $lext = strtolower(pathinfo($_FILES['court_logo']['name'], PATHINFO_EXTENSION));
                if(in_array($lext, $allowed))
                {
                    if(!is_dir("uploads/courts"))
                        mkdir("uploads/courts", 0777, true);
                    $logopath = "uploads/courts/logo_" . time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $_FILES['court_logo']['name']);
                    move_uploaded_file($_FILES['court_logo']['tmp_name'], $logopath);
                }
            }

            $name_sql = str_replace("'", "''", $name);
            $city_sql = str_replace("'", "''", $city);
            $addr_sql = str_replace("'", "''", $address);
            $img_sql = str_replace("'", "''", (string)$imgpath);
            $days_sql = str_replace("'", "''", $opendays);

            if($logopath != null && $logopath != "")
                $logo_sql = "'" . str_replace("'", "''", $logopath) . "'";
            else
                $logo_sql = "NULL";

            $usql = "UPDATE dryve_courts
                     SET name = '$name_sql', city = '$city_sql', address = '$addr_sql', price = $price,
                         image_path = '$img_sql', logo_path = $logo_sql, open_hour = $openhour, close_hour = $closehour, open_days = '$days_sql'
                     WHERE id = $courtid AND manager_id = $userid";
            $ustmt = sqlsrv_query($conn, $usql);

            if($ustmt === false)
                $message = "Could not save changes.";
            else
            {
                $message = "Court details updated!";
                $msgtype = "success";
                $stmt = sqlsrv_query($conn, $sql);
                $court = sqlsrv_fetch_array($stmt);
            }
        }
    }

    if(!empty($court['open_days']))
        $currentdays = explode(',', $court['open_days']);
    else
        $currentdays = ['1','2','3','4','5','6','7'];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Edit Court</title>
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
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Edit Court</span>
                    </div>
                    <a href="manager-profile.php" class="mgr-user-chip">
                        <img src="<?php echo $mgravat; ?>" alt="Manager">
                        <span><?php echo $mgrname; ?></span>
                    </a>
                </header>

                <main class="mgr-content">
                    <div class="mgr-banner">
                        <div>
                            <h1><?php echo htmlspecialchars($court['name']); ?></h1>
                            <p>Update operating hours, open days, hourly rates, or venue photos.</p>
                        </div>
                        <a href="manage-courts.php" class="cp-btn cp-btn-ghost">&larr; Back to Courts</a>
                    </div>

                    <?php if($message != "") { ?>
                        <div class="auth-message <?php echo $msgtype; ?> mb-4"><?php echo $message; ?></div>
                    <?php } ?>

                    <div class="mgr-two-col">
                        <section class="p-card">
                            <h2>Court Settings</h2>
                            <form method="post" enctype="multipart/form-data">
                                <div class="form-grid">
                                    <div class="field">
                                        <label>Court Name</label>
                                        <input type="text" name="name" value="<?php echo htmlspecialchars($court['name']); ?>" required>
                                    </div>
                                    <div class="field">
                                        <label>City</label>
                                        <input type="text" name="city" value="<?php echo htmlspecialchars($court['city']); ?>" required>
                                    </div>
                                    <div class="field full">
                                        <label>Street Address</label>
                                        <input type="text" name="address" value="<?php echo htmlspecialchars($court['address']); ?>" required>
                                    </div>
                                    <div class="field">
                                        <label>Opens At</label>
                                        <select name="open_hour">
                                            <?php echo houroptions(0, 23, $court['open_hour']); ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Closes At</label>
                                        <select name="close_hour">
                                            <?php echo houroptions(1, 24, $court['close_hour']); ?>
                                        </select>
                                    </div>
                                    <div class="field full">
                                        <label>Hourly Rate (₱)</label>
                                        <input type="number" name="price" step="0.01" min="1" value="<?php echo htmlspecialchars($court['price']); ?>" required>
                                    </div>
                                    <div class="field full">
                                        <label>Days Open</label>
                                        <?php echo daycheckboxes($currentdays); ?>
                                    </div>
                                    <div class="field">
                                        <label>Replace Cover Photo (Optional)</label>
                                        <input type="file" name="court_image" accept="image/*">
                                    </div>
                                    <div class="field">
                                        <label>Replace Logo / Avatar (Optional)</label>
                                        <input type="file" name="court_logo" accept="image/*">
                                    </div>
                                </div>
                                <button type="submit" name="save_court" class="submit-btn">Save Changes</button>
                            </form>
                        </section>

                        <section class="p-card">
                            <h2>Preview &amp; Danger Zone</h2>
                            <img src="<?php echo $court['image_path']; ?>" alt="Court preview" class="edit-preview">
                            <p class="delete-note">Deleting this court will permanently remove all its bookings, open play sessions, and blocked hours.</p>
                            <form method="post">
                                <label class="agree">
                                    <input type="checkbox" name="confirm_delete">
                                    <span>I understand this action cannot be undone.</span>
                                </label>
                                <button type="submit" name="delete_court" class="danger-btn">Delete Court</button>
                            </form>
                        </section>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>