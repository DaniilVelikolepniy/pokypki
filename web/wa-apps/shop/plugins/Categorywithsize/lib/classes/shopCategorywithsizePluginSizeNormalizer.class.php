<?php

class shopCategorywithsizePluginSizeNormalizer
{
    public static function normalize($value)
    {
        $value = mb_strtolower(trim((string)$value));

        $search = array('х', 'Х', 'X');
        $value = str_replace($search, 'x', $value);

        while (strpos($value, '  ') !== false) {
            $value = str_replace('  ', ' ', $value);
        }

        $value = str_replace(' x ', 'x', $value);
        $value = str_replace(' x', 'x', $value);
        $value = str_replace('x ', 'x', $value);

        return trim($value);
    }
}