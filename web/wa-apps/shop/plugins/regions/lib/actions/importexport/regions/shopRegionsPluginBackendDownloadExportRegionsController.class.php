<?php

class shopRegionsPluginBackendDownloadExportRegionsController extends shopRegionsCsvDownloadExportController
{
    protected function getFilename()
    {
        $date = date('Ymd_His');

        return "export_regions_{$date}.csv";
    }
}
