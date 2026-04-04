<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 5/27/16
 * Time: 12:41 PM
 */
class shopKmsuppliersPluginExcelSpreadsheetReader extends shopKmsuppliersPluginExcel
{
    protected function autoloadClasses()
    {
        waAutoload::getInstance()->add(
            array(
                'SpreadsheetReader' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PhpExcelReader/SpreadsheetReader.php',
                'SpreadsheetReader_CSV' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PhpExcelReader/SpreadsheetReader_CSV.php',
                'SpreadsheetReader_XLS' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PhpExcelReader/SpreadsheetReader_XLS.php',
                'SpreadsheetReader_XLSX' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PhpExcelReader/SpreadsheetReader_XLSX.php',
                'Spreadsheet_Excel_Reader' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PhpExcelReader/php-excel-reader/excel_reader2.php',
            )
        );
    }

    public function read()
    {
        $this->log('::START PRICE READING:: ' . $this->filename);
        $this->log(':memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        try {
            $this->readPrice();
        } catch (waException $ex) {
            $this->log('error reading: ' . $ex->getMessage());
        }

        $this->log(':peak :memory peak usage:' . memory_get_peak_usage(true) / 1024 . 'Kb');
        $this->log('::END PRICE READING::');
        
        return $this->supplier_article;
    }

    protected function readPrice()
    {
        $this->log('trying to load file ' . $this->filename);
        /** @var SpreadsheetReader $this->reader */
        $this->reader = new SpreadsheetReader($this->filename, false, false, array(
            'Delimiter' => $this->getCsvDelimiter(),
            'Enclosure' => $this->getCsvEnclosure(),
            'Encoding'  => $this->getCsvEncoding(),
        ));
        $this->log('file loaded! :memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        $sheets = $this->reader->Sheets();
        $this->log('sheets list: ' . implode(', ', $sheets));
        foreach ($sheets as $index => $name) {
            $this->sheet_name = $index;
            if (in_array($name, $this->settings['sheet']) || $this->reader->getType() === SpreadsheetReader::TYPE_CSV) {
                $this->readSheet();
            }
        }
        unset($sheets);
        unset($this->reader);
    }

    protected function readSheet()
    {
        $this->reader->ChangeSheet($this->sheet_name);

        $this->saveRowsData($this->reader);
    }
}
