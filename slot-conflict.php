<?php
    function has_slot_conflict($conn, $courtid, $date, $starthour, $endhour, $ignoreplayid = 0)
    {
        $courtid = (int)$courtid;
        $starthour = (int)$starthour;
        $endhour = (int)$endhour;
        $ignoreplayid = (int)$ignoreplayid;
        $date = str_replace("'", "''", $date);

        # check court operating hours
        $csql = "SELECT open_hour, close_hour FROM dryve_courts WHERE id = $courtid";
        $cres = sqlsrv_query($conn, $csql);
        $court = sqlsrv_fetch_array($cres);

        if(!$court)
            return true;

        if($starthour < (int)$court['open_hour'] || $endhour > (int)$court['close_hour'])
            return true;

        # check existing player bookings
        $bsql = "SELECT COUNT(*) AS cnt FROM dryve_bookings
                 WHERE court_id = $courtid AND booking_date = '$date'
                 AND start_hour < $endhour AND (start_hour + 1) > $starthour";
        $brow = sqlsrv_fetch_array(sqlsrv_query($conn, $bsql));
        if($brow && (int)$brow['cnt'] > 0)
            return true;

        # check existing open plays
        $opsql = "SELECT COUNT(*) AS cnt FROM dryve_open_plays
                  WHERE court_id = $courtid AND play_date = '$date' AND id <> $ignoreplayid
                  AND start_hour < $endhour AND end_hour > $starthour";
        $oprow = sqlsrv_fetch_array(sqlsrv_query($conn, $opsql));
        if($oprow && (int)$oprow['cnt'] > 0)
            return true;

        # check blocked slots
        $blsql = "SELECT COUNT(*) AS cnt FROM dryve_blocked_slots
                  WHERE court_id = $courtid AND block_date = '$date'
                  AND start_hour < $endhour AND end_hour > $starthour";
        $blrow = sqlsrv_fetch_array(sqlsrv_query($conn, $blsql));
        if($blrow && (int)$blrow['cnt'] > 0)
            return true;

        return false;
    }
?>