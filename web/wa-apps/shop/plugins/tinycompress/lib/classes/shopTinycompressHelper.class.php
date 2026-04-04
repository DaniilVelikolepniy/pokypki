<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressHelper
{

    public static function getSettings()
    {
        static $settings = array();
        if (!$settings) {
            $app_settings = new waAppSettingsModel();
            $settings = $app_settings->get(array('shop', 'tinycompress'));
        }
        return $settings;
    }

}
