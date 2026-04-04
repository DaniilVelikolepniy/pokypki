<?php

class shopRegionsLocationService
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getByFiasId($fias_id)
    {
        $dadata_client = shopRegionsDadataClient::getInstance();

        if (!$dadata_client) {
            return null;
        }

        $result = $dadata_client->querySuggestions('/findById/address', [
            'count' => 1,
            'query' => $fias_id
        ], waNet::METHOD_POST);

        if (!isset($result['suggestions'][0]['data'])) {
            return null;
        }

        $builder = shopRegionsDadataLocationBuilder::getInstance();

        return $builder->build($result['suggestions'][0]['data']);
    }

    public function getByCityId($city_id)
    {
        $city = shopRegionsCity::load($city_id);

        if (!$city) {
            return null;
        }

        return $city->getLocation();
    }
}
