<?php
    if(!isset($activepage))
        $activepage = "";

    $act_dash = ($activepage == "dashboard") ? "active" : "";
    $act_courts = ($activepage == "courts") ? "active" : "";
    $act_plays = ($activepage == "open-plays") ? "active" : "";
    $act_book = ($activepage == "bookings") ? "active" : "";
    $act_block = ($activepage == "blocked") ? "active" : "";
    $act_prof = ($activepage == "profile") ? "active" : "";
?>
<aside class="mgr-sidebar">
    <a href="manager-dashboard.php" class="mgr-brand">
        <img src="images/Dryve_Logo_Green.png" alt="Dryve">
    </a>

    <div>
        <span class="mgr-nav-label">Overview</span>
        <ul class="mgr-nav">
            <li><a href="manager-dashboard.php" class="<?php echo $act_dash; ?>"><i class="fa-solid fa-table-cells-large"></i>Dashboard</a></li>
            <li><a href="manage-courts.php" class="<?php echo $act_courts; ?>"><i class="fa-solid fa-table-tennis-paddle-ball"></i>My Courts</a></li>
        </ul>
    </div>

    <div>
        <span class="mgr-nav-label">Operations</span>
        <ul class="mgr-nav">
            <li><a href="manage-open-plays.php" class="<?php echo $act_plays; ?>"><i class="fa-solid fa-users"></i>Open Plays</a></li>
            <li><a href="manage-bookings.php" class="<?php echo $act_book; ?>"><i class="fa-solid fa-calendar-check"></i>Bookings</a></li>
            <li><a href="manage-blocked.php" class="<?php echo $act_block; ?>"><i class="fa-solid fa-ban"></i>Block Hours</a></li>
        </ul>
    </div>

    <div>
        <span class="mgr-nav-label">Account</span>
        <ul class="mgr-nav">
            <li><a href="manager-profile.php" class="<?php echo $act_prof; ?>"><i class="fa-solid fa-user-gear"></i>Profile</a></li>
            <li><a href="logout.php" class="mgr-logout-link" onclick="return confirm('Are you sure you want to log out?');"><i class="fa-solid fa-right-from-bracket"></i>Log out</a></li>
        </ul>
    </div>

    <div class="mgr-sidebar-foot">
        <img src="images/Dryve_Logo_Green.png" alt="Dryve">
        <small>&copy; <?php echo date('Y'); ?> Dryve Pickleball Booking.</small>
    </div>
</aside>