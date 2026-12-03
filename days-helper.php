<?php
    # clean selected day checkboxes
    function sanitizeopendays($raw)
    {
        if(!is_array($raw))
            return "";

        $valid = [];
        foreach($raw as $d)
        {
            $num = (int)$d;
            if($num >= 1 && $num <= 7)
                $valid[] = (string)$num;
        }
        $valid = array_unique($valid);
        sort($valid);
        return implode(',', $valid);
    }

    # turn day numbers into readable labels
    function formatopendays($daysstr)
    {
        if(trim((string)$daysstr) == "")
            $daysstr = "1,2,3,4,5,6,7";

        if($daysstr == "1,2,3,4,5,6,7")
            return "Daily (Mon - Sun)";
        if($daysstr == "1,2,3,4,5")
            return "Weekdays (Mon - Fri)";
        if($daysstr == "6,7")
            return "Weekends (Sat - Sun)";

        $names = [
            '1' => 'Mon',
            '2' => 'Tue',
            '3' => 'Wed',
            '4' => 'Thu',
            '5' => 'Fri',
            '6' => 'Sat',
            '7' => 'Sun'
        ];

        $parts = explode(',', $daysstr);
        $out = [];
        foreach($parts as $p)
        {
            $p = trim($p);
            if(isset($names[$p]))
                $out[] = $names[$p];
        }

        if(count($out) > 0)
            return implode(', ', $out);
        else
            return "Daily";
    }

    # build weekday checkbox pills
    function daycheckboxes($selected)
    {
        if(!is_array($selected))
        {
            if(trim((string)$selected) != "")
                $selected = explode(',', $selected);
            else
                $selected = ['1','2','3','4','5','6','7'];
        }

        $days = [
            '1' => 'Mon',
            '2' => 'Tue',
            '3' => 'Wed',
            '4' => 'Thu',
            '5' => 'Fri',
            '6' => 'Sat',
            '7' => 'Sun'
        ];

        $html = "<div class='day-picker'>";
        foreach($days as $num => $lbl)
        {
            if(in_array((string)$num, $selected))
                $chk = "checked";
            else
                $chk = "";

            $html .= "<label class='day-pill'>
                        <input type='checkbox' name='open_days[]' value='$num' $chk>
                        <span>$lbl</span>
                      </label>";
        }
        $html .= "</div>";
        return $html;
    }
?>