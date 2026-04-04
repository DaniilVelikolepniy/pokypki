<?php

class shopRegionsCityReplacesSet extends shopRegionsReplacesSet
{
    public function getReplaces()
    {
        $routing = shopRegionsRouting::getInstance();
        $city = $routing->getCurrentCity();

        if (!$city) {
            return array();
        }

        $settings = shopRegionsSettings::getInstance();
        $params = $settings->getParams();
        $city_params = array();

        if ($city instanceof shopRegionsCity) {
            foreach ($params as $_param) {
                $param = shopRegionsParam::build($_param);

                if ($param instanceof shopRegionsParam) {
                    $city_params[$param->getID()] = $city->getParam($param->getID());
                }
            }
        }

        $replaces = array(
            new shopRegionsMetaReplacesSet($this->view),
            new shopRegionsVariable('region_name', $city->getName()),
            new shopRegionsVariable('region_phone', $city->getPhone()),
            new shopRegionsVariable('region_email', $city->getEmail()),
            new shopRegionsVariable('region_schedule', $city->getSchedule()),
            new shopRegionsVariable('region_zip', $city->getZip()),
            new shopRegionsVariable('region_geo_lat', $city->getGeoLat()),
            new shopRegionsVariable('region_geo_lon', $city->getGeoLon()),
            new shopRegionsVariable('region_area', $city->getAreaName()),
            new shopRegionsVariable('region_country', $city->getCountryName()),
        );

        foreach ($city_params as $param_id => $value) {
            $replaces[] = new shopRegionsVariable('region_field_' . $param_id, $value);
        }

        return $replaces;
    }
}
