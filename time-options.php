<?php
    # build dropdown options for hours
    function houroptions($min, $max, $selected)
    {
        $html = "";
        for($h = $min; $h <= $max; $h++)
        {
            if($h == 0)
                $label = "12:00 AM (Midnight)";
            else if($h == 12)
                $label = "12:00 PM (Noon)";
            else if($h == 24)
                $label = "12:00 AM (Next Day)";
            else if($h < 12)
                $label = $h . ":00 AM";
            else
                $label = ($h - 12) . ":00 PM";

            if($h == $selected)
                $sel = "selected";
            else
                $sel = "";

            $html .= "<option value='$h' $sel>$label</option>";
        }
        return $html;
    }
?>