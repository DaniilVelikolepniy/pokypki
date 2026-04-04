<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 5/27/16
 * Time: 12:41 PM
 */
class shopKmsuppliersPluginExcelSimpleXLSX extends shopKmsuppliersPluginExcel
{
    protected $row_end;

    protected function autoloadClasses()
    {
        waAutoload::getInstance()->add(
            array(
                'SimpleXLSX' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/SimpleXLSX/simplexlsx.class.php',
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

    protected function readSheet()
    {
        $all_rows = $this->reader->rows($this->sheet_name);
        $this->log('rows read! :memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');
        $this->settings['row_end'] = min($this->row_end, count($all_rows));

        $this->saveRowsData($all_rows);
    }

    protected function readPrice()
    {
        $this->log('trying to load file ' . $this->filename);
        try {
            $this->reader = new SimpleXLSX($this->filename);
            if ($this->reader->success()) {
                $this->log('file loaded! :memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

                $this->row_end = $this->settings['row_end'];
                $sheets = $this->reader->sheetNames();
                foreach ($sheets as $index => $name) {
                    if (in_array($name, $this->settings['sheet'])) {
                        $this->sheet_name = $index;

                        $this->readSheet();
                    }
                }
            } else {
                $this->error = $this->reader->error();
                $this->log('Error file loading! ' . $this->reader->error());
            }
        } catch (waException $ex) {
            $this->error = $ex->getMessage();
            $this->log("error: " . $ex->getMessage());
            throw $ex;
        }

        unset($this->reader);
    }
}
