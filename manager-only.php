<?php
    if(!isset($_SESSION['user_id']))
    {
        $_SESSION['login_message'] = "Please log in to continue.";
        header("Location: login.php");
        exit;
    }

    if($_SESSION['role'] != 'manager')
    {
        header("Location: main.php");
        exit;
    }
?>