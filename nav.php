<?php
    if(isset($_SESSION['role']))
        $role = $_SESSION['role'];
    else
        $role = 'guest';

    if($role == 'manager')
    {
        $homelink = "manager-dashboard.php";
        $profilelink = "manager-profile.php";
    }
    else if($role == 'player')
    {
        $homelink = "player-dashboard.php";
        $profilelink = "profile.php";
    }
    else
    {
        $homelink = "main.php";
        $profilelink = "profile.php";
    }

    if(!isset($activepage))
        $activepage = "";

    $act1 = "";
    $act2 = "";
    $act3 = "";

    if($activepage == "book")
        $act1 = "class='active'";
    if($activepage == "open-play")
        $act2 = "class='active'";
    if($activepage == "dashboard" || $activepage == "profile")
        $act3 = " active";

    # navbar links for players vs guests
    if($role == 'player')
    {
        $navcenter = "<li><a href='book.php' $act1>Courts</a></li>
                      <li><a href='open-play.php' $act2>Open Play</a></li>";
    }
    else
    {
        $navcenter = "<li><a href='book.php' $act1>Courts</a></li>
                      <li><a href='open-play.php' $act2>Open Play</a></li>
                      <li><a href='login.php#signup'>For Venue Managers</a></li>";
    }

    if(isset($_SESSION['user_name']))
    {
        $chipname = htmlspecialchars($_SESSION['user_name']);
        if(!empty($_SESSION['profile_path']))
            $chipavatar = $_SESSION['profile_path'];
        else
            $chipavatar = "images/default-avatar.png";

        $navright = "<li>
                        <a href='$profilelink' class='profile$act3'>
                            <img src='$chipavatar' alt='Avatar' class='avatar-img'>
                            <span class='profile-name'>$chipname</span>
                        </a>
                    </li>";
    }
    else
    {
        $navright = "<li><a href='login.php'>Log in</a></li>";
    }
?>
<nav>
    <a href="<?php echo $homelink; ?>" class="logo"><img src="images/Dryve_Logo_Green.png" alt="Dryve Logo"></a>

    <ul class="nav-center">
        <?php echo $navcenter; ?>
    </ul>

    <ul class="nav-right">
        <?php echo $navright; ?>
    </ul>
</nav>