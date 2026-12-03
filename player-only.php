<?php
    if(!isset($_SESSION['user_id']))
    {
        $_SESSION['login_message'] = "Please log in to continue.";
        $_SESSION['return_to'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit;
    }

    if($_SESSION['role'] != 'player')
    {
        header("Location: main.php");
        exit;
    }
?>