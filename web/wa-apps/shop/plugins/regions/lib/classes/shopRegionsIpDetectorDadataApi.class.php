<?php

class shopRegionsIpDetectorDadataApi extends shopRegionsIpDetector
{
    public function getLocationByIp($ip)
    {
        $dadata_client = shopRegionsDadataClient::getInstance();

        if (!$dadata_client) {
            return null;
        }

        try {
            $result = $dadata_client->querySuggestions('/iplocate/address', [
                'ip' => $ip
            ], waNet::METHOD_POST);
        } catch (Exception $e) {
            waLog::log(get_class($e) . ": {$e->getMessage()}\n\n{$e->getTraceAsString()}", 'shop/plugins/regions/dadata.error.log');
            return null;
        }

        $builder = shopRegionsDadataLocationBuilder::getInstance();

        if (!isset($result['location']['data'])) {
            return null;
        }

        return $builder->build($result['location']['data']);
    }
}
