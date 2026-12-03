<?php
    session_start();

    # login messages
    $login_alert = "";
    if(isset($_SESSION['login_error']))
    {
        $login_alert = "<div class='auth-message error'><p>" . htmlspecialchars($_SESSION['login_error']) . "</p></div>";
        unset($_SESSION['login_error']);
    }
    else if(isset($_SESSION['login_message']))
    {
        $login_alert = "<div class='auth-message error'><p>" . htmlspecialchars($_SESSION['login_message']) . "</p></div>";
        unset($_SESSION['login_message']);
    }
    else if(isset($_SESSION['login_success']))
    {
        $login_alert = "<div class='auth-message success'><p>" . htmlspecialchars($_SESSION['login_success']) . "</p></div>";
        unset($_SESSION['login_success']);
    }

    if(isset($_SESSION['old_login_email']))
    {
        $old_login_email = htmlspecialchars($_SESSION['old_login_email']);
        unset($_SESSION['old_login_email']);
    }
    else
        $old_login_email = "";

    # signup messages and saved values
    $signup_alert = "";
    if(isset($_SESSION['signup_error']))
    {
        $signup_alert = "<div class='auth-message error'><p>" . htmlspecialchars($_SESSION['signup_error']) . "</p></div>";
        unset($_SESSION['signup_error']);
    }

    if(isset($_SESSION['old_signup']))
    {
        $old = $_SESSION['old_signup'];
        unset($_SESSION['old_signup']);
    }
    else
        $old = [];

    $old_first = isset($old['first_name']) ? htmlspecialchars($old['first_name']) : "";
    $old_last = isset($old['last_name']) ? htmlspecialchars($old['last_name']) : "";
    $old_email = isset($old['email']) ? htmlspecialchars($old['email']) : "";
    $old_phone = isset($old['phone']) ? htmlspecialchars($old['phone']) : "";
    $old_role = isset($old['role']) ? $old['role'] : "player";
    $old_cname = isset($old['court_name']) ? htmlspecialchars($old['court_name']) : "";
    $old_ccity = isset($old['court_city']) ? htmlspecialchars($old['court_city']) : "";
    $old_caddr = isset($old['court_address']) ? htmlspecialchars($old['court_address']) : "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dryve: Log in</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="extra-styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&family=Krub:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <section class="auth-page">
        <nav>
            <a href="main.php" class="logo"><img src="images/Dryve_Logo_Green.png" alt="Dryve Logo"></a>

            <ul class="nav-right">
                <li><a href="book.php" class="active">Browse Courts</a></li>
            </ul>
        </nav>

        <div class="auth-wrap">
            <div class="auth-card">

                <div class="auth-tabs">
                    <a href="#login" class="auth-tab tab-login">Log-in</a>
                    <a href="#signup" class="auth-tab tab-signup">Sign-up</a>
                </div>

                <!-- signup form -->
                <form class="auth-form" id="signup" action="signupform.php" method="post">
                    <h1>Create your Account</h1>
                    <p class="auth-sub">It takes less than a minute.</p>

                    <?php echo $signup_alert; ?>

                    <div class="form-grid">

                        <div class="field">
                            <label for="first-name">First name</label>
                            <input type="text" id="first-name" name="first_name" value="<?php echo $old_first; ?>" placeholder="Juan" required>
                        </div>

                        <div class="field">
                            <label for="last-name">Last name</label>
                            <input type="text" id="last-name" name="last_name" value="<?php echo $old_last; ?>" placeholder="Dela Cruz" required>
                        </div>

                        <div class="field full">
                            <label for="signup-email">Email</label>
                            <input type="email" id="signup-email" name="email" value="<?php echo $old_email; ?>" placeholder="you@email.com" required>
                        </div>

                        <div class="field full">
                            <label for="signup-phone">Mobile number</label>
                            <input type="tel" id="signup-phone" name="phone" value="<?php echo $old_phone; ?>" placeholder="0917 555 0123" required>
                        </div>
                        
                        <div class="field full">
                            <label for="signup-password">Password</label>
                            <input type="password" id="signup-password" name="password" placeholder="At least 8 characters" minlength="8" required>
                        </div>

                        <div class="field full">
                            <label for="signup-confirm">Confirm password</label>
                            <input type="password" id="signup-confirm" name="confirm_password" placeholder="Re-enter your password" required>
                        </div>

                        <div class="field full">
                            <label>I am signing up as a</label>
                            <div class="role-choice">
                                <label class="role-option">
                                    <input type="radio" name="role" value="player" <?php if($old_role == 'player') echo 'checked'; ?>>
                                    <span>Player</span>
                                </label>
                                <label class="role-option">
                                    <input type="radio" name="role" value="manager" <?php if($old_role == 'manager') echo 'checked'; ?>>
                                    <span>Venue Manager</span>
                                </label>
                            </div>
                        </div>

                        <div class="venue-fields">
                            <div class="field full">
                                <label for="court-name">Venue / Court name</label>
                                <input type="text" id="court-name" name="court_name" value="<?php echo $old_cname; ?>" placeholder="Dink Zone Pickleball">
                            </div>

                            <div class="field">
                                <label for="court-city">City</label>
                                <input type="text" id="court-city" name="court_city" value="<?php echo $old_ccity; ?>" placeholder="Dasmariñas">
                            </div>

                            <div class="field">
                                <label for="court-address">Address / Location</label>
                                <input type="text" id="court-address" name="court_address" value="<?php echo $old_caddr; ?>" placeholder="Aguinaldo Hwy, Salitran">
                            </div>
                        </div>

                    </div>

                    <button type="submit" class="submit-btn">Create account</button>

                    <p class="auth-switch">Already have an account? <a href="#login" class="auth-link">Log in</a></p>
                </form>

                <!-- login form -->
                <form class="auth-form" id="login" action="loginform.php" method="post">
                    <h1>Welcome Back!</h1>
                    <p class="auth-sub">Log-in to Book Courts and Join Open Play.</p>

                    <?php echo $login_alert; ?>

                    <div class="field">
                        <label for="login-email">Email</label>
                        <input type="email" id="login-email" name="email" value="<?php echo $old_login_email; ?>" placeholder="you@email.com" required>
                    </div>

                    <div class="field">
                        <label for="login-password">Password</label>
                        <input type="password" id="login-password" name="password" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" class="submit-btn">Log-in</button>

                    <p class="auth-switch">New to Dryve? <a href="#signup" class="auth-link">Create an Account</a></p>
                </form>

            </div>
        </div>
    </section>

<?php include 'footer.php'; ?>
</body>
</html>