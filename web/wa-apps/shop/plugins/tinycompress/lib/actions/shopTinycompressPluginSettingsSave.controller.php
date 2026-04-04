<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPluginSettingsSaveController extends waJsonController
{

    public function execute()
    {
        $api_key = waRequest::post("api_key", "");
        $protect = waRequest::post("protect");
        $logging = waRequest::post("logging");

        $app_settings = new waAppSettingsModel();
        $app_settings->set(array('shop', 'tinycompress'), 'api_key', $api_key);
        $app_settings->set(array('shop', 'tinycompress'), 'protect', $protect);
        $app_settings->set(array('shop', 'tinycompress'), 'logging', $logging);
    }

}
