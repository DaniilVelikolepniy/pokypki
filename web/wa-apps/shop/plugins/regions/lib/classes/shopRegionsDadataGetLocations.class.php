<?php

class shopRegionsDadataGetLocations
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self(
                shopRegionsSettings::getInstance()
            );
        }

        return self::$instance;
    }

    private $settings;

    public function __construct(shopRegionsSettings $settings)
    {
        $this->settings = $settings;
    }

    public function getLocations()
    {
        $locations = array_map(function ($country_iso_code) {
            return ['country_iso_code' => $country_iso_code];
        }, array_filter(array_map('trim', explode(',', $this->settings->dadata_countries))));

        if (!$locations) {
            $locations = [
                ['country' => '*']
            ];
        }

        return $locations;
    }
}
