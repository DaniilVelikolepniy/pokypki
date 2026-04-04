<?php

abstract class shopRegionsIpDetector
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            $settings = shopRegionsSettings::getInstance();

            if ($settings->ip_detect_mode === shopRegionsSettings::IP_DETECT_MODEL_SXGEO_LOCAL) {
                self::$instance = new shopRegionsIpDetectorSxGeoLocal();
            } elseif ($settings->ip_detect_mode === shopRegionsSettings::IP_DETECT_MODEL_SXGEO_API) {
                self::$instance = new shopRegionsIpDetectorSxGeoApi($settings->ip_detect_sxgeo_api_key);
            } elseif ($settings->ip_detect_mode === shopRegionsSettings::IP_DETECT_MODEL_DADATA_API) {
                self::$instance = new shopRegionsIpDetectorDadataApi();
            } else {
                throw new waException('Unknown ip_detect_mode: ' . $settings->ip_detect_mode);
            }
        }

        return self::$instance;
    }

    /**
     * @param string $ip
     * @return shopRegionsLocation|null
     */
    abstract public function getLocationByIp($ip);
}
