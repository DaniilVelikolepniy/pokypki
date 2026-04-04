<?php

class shopRegionsIpDetectorSxGeoApi extends shopRegionsIpDetector
{
    private $key;

    public function __construct($key)
    {
        $this->key = $key;
    }

    public function getLocationByIp($ip)
    {
        if (strpos($ip, ':') !== false) {
            return null;
        }

        $net = new waNet([
            'format' => waNet::FORMAT_JSON,
            'timeout' => 2
        ]);

        try {
            if ($this->key) {
                $result = $net->query("https://api.sypexgeo.net/{$this->key}/json/{$ip}");
            } else {
                $result = $net->query("https://api.sypexgeo.net/json/{$ip}");
            }
        } catch (Exception $e) {
            waLog::log(get_class($e) . ": {$e->getMessage()}\n\n{$e->getTraceAsString()}", 'shop/plugins/regions/sxgeoapi.error.log');
            return null;
        }

        $builder = new shopRegionsSxGeoLocationBuilder();

        return $builder->build($result);
    }
}
