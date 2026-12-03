<?php
    session_start();

    if($_SERVER['REQUEST_METHOD'] != 'POST')
    {
        header("Location: login.php");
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

    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $email_sql = str_replace("'", "''", $email);

    # check if email exists in database
    $sql = "SELECT id, first_name, role, profile_path, password_hash FROM dryve_users WHERE email = '$email_sql'";
    $result = sqlsrv_query($conn, $sql);

    if($result === false)
        die(print_r(sqlsrv_errors(), true));

    $user = sqlsrv_fetch_array($result);

    if(!$user)
    {
        $_SESSION['login_error'] = "No account found with that email.";
        $_SESSION['old_login_email'] = $email;
        header("Location: login.php#login");
        exit;
    }
    else if(!password_verify($password, $user['password_hash']))
    {
        $_SESSION['login_error'] = "Incorrect password.";
        $_SESSION['old_login_email'] = $email;
        header("Location: login.php#login");
        exit;
    }
    else
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['first_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['profile_path'] = $user['profile_path'];

        if(isset($_SESSION['return_to']))
        {
            $next = $_SESSION['return_to'];
            unset($_SESSION['return_to']);
            header("Location: $next");
        }
        else if($user['role'] == 'manager')
            header("Location: manager-dashboard.php");
        else
            header("Location: player-dashboard.php");
        exit;
    }
?>