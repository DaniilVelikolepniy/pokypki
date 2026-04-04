<?php

class shopRegionsGeoDistanceCalculator
{
    public static function distance($lat1, $lon1, $lat2, $lon2)
    {
        $EARTH_RADIUS = 6378137;
        $radLat1 = self::rad($lat1);
        $radLat2 = self::rad($lat2);
        $a = $radLat1 - $radLat2;
        $b = self::rad($lon1) - self::rad($lon2);
        $s = 2 * asin(sqrt(pow(sin($a / 2), 2) + cos($radLat1) * cos($radLat2) * pow(sin($b / 2), 2)));

        return $s * $EARTH_RADIUS / 1000;
    }

    private static function rad($d)
    {
        return $d * M_PI / 180.0;
    }
}
