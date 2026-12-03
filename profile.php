<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'player-only.php';

    $activepage = "profile";
    $id = (int)$_SESSION['user_id'];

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
    $type = "error";

    if(isset($_GET['saved']))
    {
        $message = "Profile updated.";
        $type = "success";
    }

    $sql_user = "SELECT first_name, last_name, email, phone, skill_level, profile_path, FORMAT(created_at, 'MMMM yyyy') AS since FROM dryve_users WHERE id = $id";
    $res_user = sqlsrv_query($conn, $sql_user);
    $user = sqlsrv_fetch_array($res_user);

    # save updated player profile
    if(isset($_POST['first_name']))
    {
        $newFirst = trim($_POST['first_name']);
        $newLast = trim($_POST['last_name']);
        $newPhone = trim($_POST['phone']);
        $newSkill = $_POST['skill_level'];
        $avatar = $user['profile_path'];

        if($newFirst == "" || $newLast == "" || $newPhone == "")
            $message = "Please fill in your name and mobile number.";

        if($message == "" && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0)
        {
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

            if(in_array($ext, ['jpg', 'jpeg', 'png', 'webp']))
            {
                if(!is_dir("images/avatars"))
                    mkdir("images/avatars", 0777, true);

                $newpath = "images/avatars/" . time() . "_" . $id . "." . $ext;

                if(move_uploaded_file($_FILES['avatar']['tmp_name'], $newpath))
                    $avatar = $newpath;
                else
                    $message = "Could not upload the photo.";
            }
            else
                $message = "Photo must be a JPG, PNG, or WEBP file.";
        }

        if($message == "")
        {
            $first_sql = str_replace("'", "''", $newFirst);
            $last_sql = str_replace("'", "''", $newLast);
            $phone_sql = str_replace("'", "''", $newPhone);
            $skill_sql = str_replace("'", "''", $newSkill);
            $avatar_sql = str_replace("'", "''", (string)$avatar);

            $sql = "UPDATE dryve_users
                    SET first_name = '$first_sql', last_name = '$last_sql', phone = '$phone_sql', skill_level = '$skill_sql', profile_path = '$avatar_sql'
                    WHERE id = $id";
            $update = sqlsrv_query($conn, $sql);

            if($update === false)
                $message = "Could not save your changes.";
            else
            {
                $_SESSION['user_name'] = $newFirst;
                $_SESSION['profile_path'] = $avatar;
                header("Location: profile.php?saved=1");
                exit;
            }
        }
    }

    $firstName = htmlspecialchars($user['first_name']);
    $lastName = htmlspecialchars($user['last_name']);
    $email = htmlspecialchars($user['email']);
    $phone = htmlspecialchars((string)$user['phone']);
    $skillLevel = htmlspecialchars((string)$user['skill_level']);

    if(!empty($user['profile_path']))
        $avatarPath = $user['profile_path'];
    else
        $avatarPath = "images/default-avatar.png";

    if((string)$user['since'] != "")
        $sinceLabel = "Member since " . $user['since'];
    else
        $sinceLabel = "Dryve Player";

    $messagebox = "";
    if($message != "")
        $messagebox = "<div class='auth-message $type'><p>$message</p></div>";

    # recent court booking history
    $sql_b = "SELECT TOP 5 b.id, b.booking_date, b.start_hour, b.total_price, c.name, c.city
              FROM dryve_bookings b
              JOIN dryve_courts c ON b.court_id = c.id
              WHERE b.user_id = $id
              ORDER BY b.booking_date DESC, b.start_hour DESC";
    $res_b = sqlsrv_query($conn, $sql_b);

    $booking_history = "";
    while($row = sqlsrv_fetch_array($res_b))
    {
        $bid = $row['id'];
        $courtName = htmlspecialchars($row['name']);
        $city = htmlspecialchars($row['city']);
        $bookDate = $row['booking_date']->format('M j, Y');
        $startH = (int)$row['start_hour'];
        $bookTime = date('g:i A', strtotime("$startH:00"));
        $price = number_format((float)$row['total_price'], 2);

        $booking_history .= "<li>
                                <div>
                                    <strong>$courtName</strong>
                                    <small>$city &middot; $bookDate ($bookTime) &middot; Receipt #$bid</small>
                                </div>
                                <span class='p-meta'>₱$price</span>
                             </li>";
    }

    if($booking_history == "")
        $booking_history = "<li><small>No court bookings yet.</small></li>";

    # recent open play history
    $sql_op = "SELECT TOP 5 p.id AS receipt_id, p.slots_reserved, p.total_price,
                      op.play_title, op.play_date, op.start_hour,
                      c.name AS court_name
               FROM dryve_open_play_participants p
               JOIN dryve_open_plays op ON p.open_play_id = op.id
               JOIN dryve_courts c ON op.court_id = c.id
               WHERE p.user_id = $id
               ORDER BY op.play_date DESC, op.start_hour DESC";
    $res_op = sqlsrv_query($conn, $sql_op);

    $play_history = "";
    while($row = sqlsrv_fetch_array($res_op))
    {
        $rid = $row['receipt_id'];
        $title = htmlspecialchars($row['play_title']);
        $courtName = htmlspecialchars($row['court_name']);
        $shortDate = $row['play_date']->format('M j, Y');
        $slots = (int)$row['slots_reserved'];
        if($slots > 1)
            $slotLabel = "$slots slots";
        else
            $slotLabel = "1 slot";
        $total = number_format((float)$row['total_price'], 2);

        $play_history .= "<li>
                            <div>
                                <strong>$title</strong>
                                <small>$courtName &middot; $shortDate &middot; $slotLabel &middot; Receipt #$rid</small>
                            </div>
                            <span class='p-meta'>₱$total</span>
                          </li>";
    }

    if($play_history == "")
        $play_history = "<li><small>No open plays joined yet.</small></li>";
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Player Profile</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,700;1,9..144,900&family=IBM+Plex+Sans+Condensed:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </head>

    <body>
        <section class="auth-page">
            <?php include 'nav.php'; ?>

            <div class="profile-wrap">

                <div class="p-card plr-id-banner mb-4">
                    <div class="plr-id-left">
                        <img src="<?php echo $avatarPath; ?>" alt="Avatar" class="avatar-img avatar-xl">
                        <div>
                            <span class="pill mb-2 d-inline-block"><?php if($skillLevel != "") echo $skillLevel; else echo "Player"; ?></span>
                            <h1><?php echo $firstName . " " . $lastName; ?></h1>
                            <p class="member-since mb-0"><?php echo $email; ?> &middot; <?php echo $sinceLabel; ?></p>
                        </div>
                    </div>
                    <div class="plr-id-actions">
                        <a href="player-dashboard.php" class="cp-btn cp-btn-solid"><i class="fa-solid fa-table-cells-large me-2"></i>Player Dashboard</a>
                    </div>
                </div>

                <?php echo $messagebox; ?>

                <div class="plr-profile-grid">

                    <div class="profile-left">
                        <div class="p-card">
                            <h2>Edit player details</h2>
                            <form action="profile.php" method="post" enctype="multipart/form-data">
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="first-name">First name</label>
                                        <input type="text" id="first-name" name="first_name" value="<?php echo $firstName; ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="last-name">Last name</label>
                                        <input type="text" id="last-name" name="last_name" value="<?php echo $lastName; ?>" required>
                                    </div>
                                    <div class="field full">
                                        <label for="email">Email</label>
                                        <input type="email" id="email" value="<?php echo $email; ?>" readonly>
                                    </div>
                                    <div class="field">
                                        <label for="phone">Mobile number</label>
                                        <input type="tel" id="phone" name="phone" value="<?php echo $phone; ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="skill_level">Skill level</label>
                                        <select id="skill_level" name="skill_level" required>
                                            <option value="Beginner" <?php if($skillLevel == 'Beginner') echo 'selected'; ?>>Beginner (1.0 - 2.5)</option>
                                            <option value="Intermediate" <?php if($skillLevel == 'Intermediate') echo 'selected'; ?>>Intermediate (3.0 - 3.5)</option>
                                            <option value="Advanced" <?php if($skillLevel == 'Advanced') echo 'selected'; ?>>Advanced (4.0+)</option>
                                        </select>
                                    </div>
                                    <div class="field full upload">
                                        <label for="avatar">Profile photo <small>(optional)</small></label>
                                        <input type="file" id="avatar" name="avatar" accept="image/*">
                                    </div>
                                </div>
                                <button type="submit" class="submit-btn">Save changes</button>
                            </form>
                        </div>

                        <div class="p-card">
                            <h2>Account</h2>
                            <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">Log out</a>
                        </div>
                    </div>

                    <div class="profile-left">
                        <div class="p-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="mb-0">Recent court receipts</h2>
                                <a href="player-dashboard.php" class="auth-link">Manage &rarr;</a>
                            </div>
                            <ul class="p-list">
                                <?php echo $booking_history; ?>
                            </ul>
                        </div>

                        <div class="p-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="mb-0">Recent open play receipts</h2>
                                <a href="player-dashboard.php" class="auth-link">Manage &rarr;</a>
                            </div>
                            <ul class="p-list">
                                <?php echo $play_history; ?>
                            </ul>
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <?php include 'footer.php'; ?>
    </body>
</html>