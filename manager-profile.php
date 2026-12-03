<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    require 'manager-only.php';

    $activepage = "profile";
    $managerid = (int)$_SESSION['user_id'];
    $mgrname = "Manager";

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
    $type = "error";

    if(isset($_GET['saved']))
    {
        $message = "Profile updated.";
        $type = "success";
    }

    $sql2 = "SELECT first_name, last_name, email, phone, profile_path, FORMAT(created_at, 'MMMM d, yyyy') AS since
             FROM dryve_users
             WHERE id = $managerid";
    $result2 = sqlsrv_query($conn, $sql2);
    $user = sqlsrv_fetch_array($result2);

    # save manager personal details and avatar
    if(isset($_POST['first_name']))
    {
        $first = trim($_POST['first_name']);
        $last = trim($_POST['last_name']);
        $phone = trim($_POST['phone']);
        $avatar = $user['profile_path'];

        if($first == "" || $last == "" || $phone == "")
            $message = "Please fill in your name and mobile number.";

        if($message == "" && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0)
        {
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

            if(in_array($ext, ['jpg', 'jpeg', 'png', 'webp']))
            {
                if(!is_dir("images/avatars"))
                    mkdir("images/avatars", 0777, true);

                $newpath = "images/avatars/" . time() . "_" . $managerid . "." . $ext;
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
            $first_sql = str_replace("'", "''", $first);
            $last_sql = str_replace("'", "''", $last);
            $phone_sql = str_replace("'", "''", $phone);
            $avatar_sql = str_replace("'", "''", (string)$avatar);

            $sql = "UPDATE dryve_users
                    SET first_name = '$first_sql', last_name = '$last_sql', phone = '$phone_sql', profile_path = '$avatar_sql'
                    WHERE id = $managerid";
            $update = sqlsrv_query($conn, $sql);

            if($update === false)
                $message = "Could not save your changes.";
            else
            {
                $_SESSION['user_name'] = $first;
                $_SESSION['profile_path'] = $avatar;
                header("Location: manager-profile.php?saved=1");
                exit;
            }
        }
    }

    # list all courts managed by this manager
    $res_courts = sqlsrv_query($conn, "SELECT id, name, city, address FROM dryve_courts WHERE manager_id = $managerid ORDER BY id");
    $venueslist = "";
    while($c = sqlsrv_fetch_array($res_courts))
    {
        $cid = $c['id'];
        $cname = htmlspecialchars($c['name']);
        $caddr = htmlspecialchars($c['address'] . ", " . $c['city']);
        $venueslist .= "<li>
                            <div>
                                <strong>$cname</strong>
                                <small>$caddr</small>
                            </div>
                            <a href='edit-court.php?id=$cid' class='pill'>Edit</a>
                        </li>";
    }

    if($venueslist == "")
        $venueslist = "<li><small>No courts added yet. <a href='manage-courts.php' class='auth-link'>Add a court</a></small></li>";

    $firstName = htmlspecialchars($user['first_name']);
    $lastName = htmlspecialchars($user['last_name']);
    $email = htmlspecialchars($user['email']);
    $phone = htmlspecialchars((string)$user['phone']);

    if(!empty($user['profile_path']))
        $mgravat = $user['profile_path'];
    else
        $mgravat = "images/default-avatar.png";

    $membersince = "";
    if((string)$user['since'] != "")
        $membersince = "<p class='member-since'>Venue Manager &middot; Joined " . $user['since'] . "</p>";

    $messagebox = "";
    if($message != "")
        $messagebox = "<div class='auth-message $type'><p>$message</p></div>";
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Manager Profile</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,700;1,9..144,900&family=IBM+Plex+Sans+Condensed:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </head>

    <body class="mgr-shell">
        <?php include 'manager-sidebar.php'; ?>

        <div class="mgr-main">
            <header class="mgr-topbar">
                <div class="mgr-topbar-title">
                    <i class="fa-solid fa-user-gear"></i>
                    <span>Manager Profile</span>
                </div>
                <a href="manager-profile.php" class="mgr-user-chip">
                    <img src="<?php echo $mgravat; ?>" alt="Avatar">
                    <span><?php echo $firstName; ?></span>
                </a>
            </header>

            <main class="mgr-content">
                <div class="profile-wrap">

                    <div class="profile-top">
                        <img src="<?php echo $mgravat; ?>" alt="Avatar" class="avatar-img avatar-xl">
                        <h1>Hello <?php echo $firstName; ?>!</h1>
                        <?php echo $membersince; ?>
                    </div>

                    <?php echo $messagebox; ?>

                    <div class="profile-grid">

                        <div class="profile-left">
                            <div class="p-card">
                                <h2>Manager information</h2>
                                <form action="manager-profile.php" method="post" enctype="multipart/form-data">
                                    <div class="form-grid">
                                        <div class="field">
                                            <label for="first_name">First name</label>
                                            <input type="text" id="first_name" name="first_name" value="<?php echo $firstName; ?>" required>
                                        </div>
                                        <div class="field">
                                            <label for="last_name">Last name</label>
                                            <input type="text" id="last_name" name="last_name" value="<?php echo $lastName; ?>" required>
                                        </div>
                                        <div class="field full">
                                            <label for="email">Email</label>
                                            <input type="email" id="email" value="<?php echo $email; ?>" readonly>
                                        </div>
                                        <div class="field full">
                                            <label for="phone">Mobile number</label>
                                            <input type="tel" id="phone" name="phone" value="<?php echo $phone; ?>" required>
                                        </div>
                                        <div class="field full upload">
                                            <label for="avatar">Profile photo <small>(optional)</small></label>
                                            <input type="file" id="avatar" name="avatar" accept="image/*">
                                        </div>
                                    </div>
                                    <button type="submit" class="submit-btn">Save changes</button>
                                </form>
                            </div>
                        </div>

                        <div class="profile-left">
                            <div class="p-card">
                                <h2>Your courts</h2>
                                <ul class="p-list">
                                    <?php echo $venueslist; ?>
                                </ul>
                            </div>

                            <div class="p-card">
                                <h2>Account</h2>
                                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">Log out</a>
                            </div>
                        </div>

                    </div>

                </div>
            </main>
        </div>
    </body>
</html>