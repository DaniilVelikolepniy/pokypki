<?php

abstract class shopRegionsCsvDownloadExportController extends waController
{
    abstract protected function getFilename();

    public function execute()
    {
        $processId = waRequest::get('processId');

        $file = waSystem::getInstance()->getTempPath("regions/csv_export/{$processId}") . "/csv_export.csv";
        $filename = $this->getFilename();
        waFiles::readFile($file, $filename);
    }
}
