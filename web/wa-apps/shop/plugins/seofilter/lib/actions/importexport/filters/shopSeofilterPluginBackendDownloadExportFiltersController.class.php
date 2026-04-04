<?php

class shopSeofilterPluginBackendDownloadExportFiltersController extends shopSeofilterCsvDownloadExportController
{
    protected function getFilename()
    {
        $date = date('Ymd_His');

        return "export_filters_{$date}.csv";
    }
}
