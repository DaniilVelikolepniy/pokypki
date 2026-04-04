<?php

class shopRegionsSxGeoLocationBuilder
{
    public function build($result)
    {
        if ($result['city']['id'] === 0) {
            return null;
        }

        $result = $this->prepare($result);
        $country_model = new waCountryModel();
        $country = $country_model->getByField('iso2letter', strtolower($result['country']['iso']));

        if (!$country) {
            return null;
        }

        if (!empty($result['region']['iso'])) {
            list(, $region_code) = explode('-', $result['region']['iso']);

            $region_model = new waRegionModel();
            $region = $region_model->get($country['iso3letter'], $region_code);

            if ($region) {
                $region_code_or_name = $region['code'];
            }
        }

        if (!isset($region_code_or_name)) {
            if (!empty($result['region']['name_ru'])) {
                $region_code_or_name = $result['region']['name_ru'];
            } else {
                $region_code_or_name = null;
            }
        }

        return new shopRegionsLocation(
            $country['iso3letter'],
            $region_code_or_name,
            $result['city']['name_ru'],
            $result['city']['lat'],
            $result['city']['lon'],
            ''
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
        $ru_region_code = shopRegionsRegionIsoUtil::getRuRegionCodeByUaIso($result['region']['iso']);

        if (!$ru_region_code) {
            return $result;
        }

        $result['region']['iso'] = $ru_region_code;
        $result['country']['iso'] = 'RU';

        return $result;
    }

    private function replaceRuRegionIsoToRegionCode($result)
    {
        $ru_region_code = shopRegionsRegionIsoUtil::getRuRegionCodeByRuIso($result['region']['iso']);

        if (!$ru_region_code) {
            return $result;
        }

        $result['region']['iso'] = $ru_region_code;

        return $result;
    }
}
