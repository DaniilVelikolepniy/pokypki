<?php

/**
 * Class shopKmsuppliersPluginDownloaderService
 */
class shopKmsuppliersPluginDownloaderService
{
    /**
     * @param array $supplier
     *
     * @return bool|shopKmsuppliersPluginITransport
     */
    public function getDownloader(array $supplier)
    {
        $eventData = ['supplier' => $supplier];
        $eventResult = wa()->event('kmsuppliers.get_downloader', $eventData);

        $downloader = false;

        try {
            if (is_array($eventResult)) {
                foreach ($eventResult as $result) {
                    $downloader = $result;
                }
            }
        } catch (waException $ex) {
            waLog::log(
                sprintf('Error in custom downloader. %s. %s', $ex->getMessage(), $ex->getFullTraceAsString()),
                'kmsuppliers/error.log'
            );
        }

        if (!$downloader instanceof shopKmsuppliersPluginITransport) {
            $downloader = new shopKmsuppliersPluginTransportHTTP($supplier);
        }

        return $downloader;
    }
}
