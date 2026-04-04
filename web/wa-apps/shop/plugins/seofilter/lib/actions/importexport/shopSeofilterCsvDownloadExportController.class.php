<?php

abstract class shopSeofilterCsvDownloadExportController extends waController
{
    abstract protected function getFilename();

    public function execute()
    {
        $processId = waRequest::get('processId');

        $file = waSystem::getInstance()->getTempPath("seofilter/csv_export/{$processId}") . "/csv_export.csv";
        $filename = $this->getFilename();
        waFiles::readFile($file, $filename);
    }
}
