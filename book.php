<?php
    session_start();
    date_default_timezone_set('Asia/Manila');

    $activepage = "book";

    $serverName = "rJel\SQLEXPRESS";
    $connectionOptions = [
        "Database" => "Dryve",
        "Uid" => "",
        "PWD" => ""
    ];

    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if($conn === false)
        die(print_r(sqlsrv_errors(), true));

    # get search location if any
    if(isset($_GET['loc']))
        $loc = trim($_GET['loc']);
    else
        $loc = "";

    $loc_sql = str_replace("'", "''", $loc);

    # search courts
    if($loc != "")
    {
        $sql = "SELECT id, name, city, price, image_path
                FROM dryve_courts
                WHERE name LIKE '%$loc_sql%' OR city LIKE '%$loc_sql%' OR address LIKE '%$loc_sql%'
                ORDER BY name ASC";
    }
    else
    {
        $sql = "SELECT id, name, city, price, image_path
                FROM dryve_courts
                ORDER BY name ASC";
    }

    $result = sqlsrv_query($conn, $sql);

    # build court cards
    $cards = "";
    while($row = sqlsrv_fetch_array($result))
    {
        $id = $row['id'];
        $name = htmlspecialchars($row['name']);
        $city = htmlspecialchars($row['city']);
        $price = number_format((float)$row['price'], 2);
        $image = $row['image_path'];

        $cards .= "<a href='court.php?id=$id' class='book-card'>
                        <div class='image-box'>
                            <img src='$image' alt='$name'>
                            <div class='availability'>
                                <div class='chips'><span>Book &rarr;</span></div>
                            </div>
                        </div>
                        <div class='info-box'>
                            <h3>$name</h3>
                            <span class='price'>₱$price<small>/hr</small></span>
                            <span class='city'>$city</span>
                        </div>
                    </a>";
    }

    if($cards == "")
    {
        $cards = "<div class='no-results'>
                    <h2>No courts found.</h2>
                    <p>Try searching another city or court name.</p>
                  </div>";
    }

    $showloc = htmlspecialchars($loc);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dryve: Book a Court</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <link rel="stylesheet" href="extra-styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&family=Krub:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    </head>

    <body>
        <section class="book-page">
            <?php include 'nav.php'; ?>

            <h1>Book a Court</h1>

            <form class="filter-bar" method="get" action="book.php">
                <input type="text" name="loc" value="<?php echo $showloc; ?>" placeholder="Search court name, city, or address">
                <button type="submit">Search</button>
                <?php if($loc != "") { ?>
                    <a href="book.php" class="filter-reset">Clear</a>
                <?php } ?>
            </form>

            <div class="book-grid">
                <?php echo $cards; ?>
            </div>
        </section>

        <?php include 'footer.php'; ?>
    </body>
</html>