<?php

class shopRegionsDadataLocationBuilder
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


    public function build($result)
    {
        $result = $this->prepare($result);
        $country_model = new waCountryModel();
        $country = $country_model->getByField('iso2letter', strtolower($result['country_iso_code']));

        if (!$country) {
            return null;
        }

        if (!empty($result['region_iso_code'])) {
            list(, $region_code) = explode('-', $result['region_iso_code']);

            $region_model = new waRegionModel();
            $region = $region_model->get($country['iso3letter'], $region_code);

            if ($region) {
                $region_code_or_name = $region['code'];
            }
        }

        if (!isset($region_code_or_name)) {
            if (!empty($result['region'])) {
                $region_code_or_name = $result['region'];
            } else {
                $region_code_or_name = null;
            }
        }

        $city = $result['city'];

        if ($result['settlement'] && (!$city || $this->settings->switch_to_city_settlement_enabled)) {
            $city = $result['settlement'];
        }

        return new shopRegionsLocation(
            $country['iso3letter'],
            $region_code_or_name,
            $city,
            $result['geo_lat'],
            $result['geo_lon'],
            $result['postal_code']
        );
    }

    private function prepare($result)
    {
        $result = $this->replaceUaRegionToRuRegion($result);
        $result = $this->replaceRuRegionIsoToRegionCode($result);

        return $result;
    }

    private function replaceUaRegionToRuRegion($result)
    {
        $ru_region_code = shopRegionsRegionIsoUtil::getRuRegionCodeByUaIso($result['region_iso_code']);

        if (!$ru_region_code) {
            return $result;
        }

        $result['region_iso_code'] = $ru_region_code;

        return $result;
    }

    private function replaceRuRegionIsoToRegionCode($result)
    {
        $ru_region_code = shopRegionsRegionIsoUtil::getRuRegionCodeByRuIso($result['region_iso_code']);

        if (!$ru_region_code) {
            return $result;
        }

        $result['region_iso_code'] = $ru_region_code;

        return $result;
    }
}
