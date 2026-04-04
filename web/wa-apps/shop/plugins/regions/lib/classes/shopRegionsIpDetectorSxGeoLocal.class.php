<?php

class shopRegionsIpDetectorSxGeoLocal extends shopRegionsIpDetector
{
    private $created = false;
    private $reader;

    public function getLocationByIp($ip)
    {
        if (strpos($ip, ':') !== false) {
            return null;
        }

        try {
            $reader = $this->getReader();

            if (!$reader) {
                return null;
            }

            $result = $reader->getCityFull($ip);
        } catch (Exception $e) {
            waLog::log(get_class($e) . ": {$e->getMessage()}\n\n{$e->getTraceAsString()}", 'shop/plugins/regions/sxgeolocal.error.log');
            return null;
        }

        if ($result === false) {
            return null;
        }

        $builder = new shopRegionsSxGeoLocationBuilder();

        return $builder->build($result);
    }

    private function getReader()
    {
        if (!$this->created) {
            $this->reader = $this->createReader();
            $this->created = true;
        }

        return $this->reader;
    }

    private function createReader()
    {
        $path = wa()->getDataPath('plugins/regions/sxgeocity/current/SxGeoCity.dat', false, 'shop', false);

        if (!file_exists($path)) {
            waLog::log("File {$path} not exists. Go to settings and download SxGeo base", 'shop/plugins/regions/sxgeolocal.error.log');
            return null;
        }

        return new shopRegionsSxGeoReader($path);
    }
}
