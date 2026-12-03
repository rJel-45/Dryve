<?php
    session_start();

    if($_SERVER['REQUEST_METHOD'] != 'POST')
    {
        header("Location: login.php#signup");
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

    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if(isset($_POST['role']) && $_POST['role'] == 'manager')
        $role = 'manager';
    else
        $role = 'player';

    if(isset($_POST['court_name']))
        $courtName = trim($_POST['court_name']);
    else
        $courtName = "";

    if(isset($_POST['court_city']))
        $courtCity = trim($_POST['court_city']);
    else
        $courtCity = "";

    if(isset($_POST['court_address']))
        $courtAddress = trim($_POST['court_address']);
    else
        $courtAddress = "";

    # save typed values in case of error
    $_SESSION['old_signup'] = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'phone' => $phone,
        'role' => $role,
        'court_name' => $courtName,
        'court_city' => $courtCity,
        'court_address' => $courtAddress
    ];

    if(strlen($password) < 8)
    {
        $_SESSION['signup_error'] = "Password must be at least 8 characters.";
        header("Location: login.php#signup");
        exit;
    }
    else if($password != $confirm)
    {
        $_SESSION['signup_error'] = "Passwords do not match.";
        header("Location: login.php#signup");
        exit;
    }
    else if($role == 'manager' && ($courtName == "" || $courtCity == "" || $courtAddress == ""))
    {
        $_SESSION['signup_error'] = "Venue managers must enter their venue/court name, city, and address.";
        header("Location: login.php#signup");
        exit;
    }

    $email_sql = str_replace("'", "''", $email);
    $sql = "SELECT id FROM dryve_users WHERE email = '$email_sql'";
    $result = sqlsrv_query($conn, $sql);

    if($result === false)
        die(print_r(sqlsrv_errors(), true));

    $row = sqlsrv_fetch_array($result);

    if($row)
    {
        $_SESSION['signup_error'] = "An account with that email already exists.";
        header("Location: login.php#signup");
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $first_sql = str_replace("'", "''", $firstName);
    $last_sql = str_replace("'", "''", $lastName);
    $phone_sql = str_replace("'", "''", $phone);

    # save new user account
    $sql2 = "INSERT INTO dryve_users (first_name, last_name, email, phone, role, password_hash)
             VALUES ('$first_sql', '$last_sql', '$email_sql', '$phone_sql', '$role', '$hash')";
    $insert = sqlsrv_query($conn, $sql2);

    if($insert === false)
    {
        $_SESSION['signup_error'] = "Something went wrong. Please try again.";
        header("Location: login.php#signup");
        exit;
    }

    # if manager, get their new user id and create their first court
    if($role == 'manager')
    {
        $resId = sqlsrv_query($conn, "SELECT id FROM dryve_users WHERE email = '$email_sql'");
        $idRow = sqlsrv_fetch_array($resId);
        $managerId = (int)$idRow['id'];

        $cname_sql = str_replace("'", "''", $courtName);
        $ccity_sql = str_replace("'", "''", $courtCity);
        $caddr_sql = str_replace("'", "''", $courtAddress);

        $sqlCourt = "INSERT INTO dryve_courts (name, city, address, price, image_path, open_hour, close_hour, manager_id)
                     VALUES ('$cname_sql', '$ccity_sql', '$caddr_sql', 250, 'images/test.jpg', 6, 22, $managerId)";
        sqlsrv_query($conn, $sqlCourt);
    }

    unset($_SESSION['old_signup']);
    $_SESSION['login_success'] = "Account created! You can now log in.";
    header("Location: login.php#login");
    exit;
?>