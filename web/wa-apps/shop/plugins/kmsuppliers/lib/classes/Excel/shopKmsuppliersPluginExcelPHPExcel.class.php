<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 5/27/16
 * Time: 12:41 PM
 */
class shopKmsuppliersPluginExcelPHPExcel extends shopKmsuppliersPluginExcel
{
    /**
     * @var PHPExcel_Worksheet
     */
    protected $sheet;
    protected $stop;
    /**
     * @var priceReadFilter
     */
    protected $filterSubset;
    /**
     * @var PHPExcel_Reader_IReader
     */
    protected $objReader;

    protected $inputFileType;

    protected function autoloadClasses()
    {
        waAutoload::getInstance()->add(
            array(
                'PHPExcel'                            => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PHPExcel/PHPExcel.php',
                'PHPExcel_IOFactory'                  => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PHPExcel/PHPExcel/IOFactory.php',
                'PHPExcel_CachedObjectStorageFactory' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PHPExcel/PHPExcel/CachedObjectStorageFactory.php',
                'PHPExcel_Settings'                   => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PHPExcel/PHPExcel/Settings.php',
                'priceReadFilter'                     => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/PHPExcel/priceReadFilter.php',
            )
        );
//        try {
//            $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
//            $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_in_memory_gzip;
//            $cacheSettings = array(
//                'memoryCacheSize' => '24MB'
//            );
//            PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
//            PHPExcel_Settings::setCacheStorageMethod($cacheMethod);
//        } catch (waException $ex) {
//            throw new waException($ex->getMessage());
//        }
    }

    public function read()
    {
//        $this->chunked = $this->settings['chunked']; // load excel in chunks and return articled same way

        $this->log('::START PRICE READING:: ' . $this->filename);
        $this->log(':memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        $this->inputFileType = PHPExcel_IOFactory::identify($this->filename);

        foreach ($this->settings['sheet'] as $this->sheet_name) {
            $this->readSheet();
        }

        $this->log(':peak :memory peak usage:' . memory_get_peak_usage(true) / 1024 . 'Kb');
        $this->log('::END PRICE READING::');

        return $this->supplier_article;
    }

    protected function readSheet()
    {
        if ($this->inputFileType === 'Excel2003XML') { /* если это xml excel */
            $column_range = range(
                'A',
                'Z'
            ); // он почему-то смещает буквы столбцов если пропускается какой-то -> читаем много
        } else {
            $column_range = array_merge(
                [
                    !empty($this->settings['column_price']) ? $this->settings['column_price'] : "",
                    !empty($this->settings['column_discount']) ? $this->settings['column_discount'] : "",
                    !empty($this->settings['column_primary_price']) ? $this->settings['column_primary_price'] : "",
                    /* todo: добавить поддержку кастомных колонок, чтобы не хардкодить каждый раз */
                    !empty($this->settings['column_old_price']) ? $this->settings['column_old_price'] : "",
                    !empty($this->settings['column_currencies']) ? $this->settings['column_currencies'] : "",
                ],
                $this->settings['column_description'],
                $this->settings['column_article'],
                $this->settings['column_count']
            );
        }

        $this->filterSubset = new priceReadFilter(
            $column_range,
            $this->sheet_name
        );

        $this->use_row_index = true;

        try {
            $this->log('trying to create PHPExcel reader');
            $this->objReader = PHPExcel_IOFactory::createReader($this->inputFileType);

            $this->log('tuning PHPExcel reader');
            if ($this->objReader instanceof PHPExcel_Reader_CSV) {
                $this->objReader->setInputEncoding($this->getCsvEncoding());
                $this->objReader->setEnclosure($this->getCsvEnclosure());
                $this->objReader->setDelimiter($this->getCsvDelimiter());
            } else {
                $this->objReader->setReadDataOnly(true);
                $this->objReader->setLoadSheetsOnly($this->sheet_name);
                $this->objReader->setReadFilter($this->filterSubset);
            }

            $this->log(':memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

            if ($this->chunked) { // not using for now
                $this->readWithChunks();
            } else {
                $this->readPrice();
            }
        } catch (PHPExcel_Reader_Exception $ex) {
            $this->log('error while creating PHPExcel reader: ' . $ex->getMessage());
        }
    }

    /**
     * @param $settings array Price settings
     *
     * @return array|bool parsed articles or false
     * @throws Exception
     * @throws PHPExcel_Exception
     * @throws PHPExcel_Reader_Exception
     * @throws waException
     */
    protected function readWithChunks()
    {
        $this->log('trying to load file ' . $this->filename);
        $this->log(':memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        if ($this->settings['column_article']) {
            $this->supplier_article = array();

            // todo: row_end!
            $this->log('start parsing file from ' . $this->settings['row_start'] . ' row to ' . $this->settings['row_end'] . ' row with chunk=' . $this->settings['chunk_size']);

            gc_enable();

            $this->stop = false; // will true when all articles in one chunk will be empty
            for ($this->row = $this->settings['row_start']; $this->row <= $this->settings['row_end'] && !$this->stop; $this->row += $this->settings['chunk_size']) {
                $this->log('chunk: ' . $this->row . '-' . ($this->row + $this->settings['chunk_size']));
                $this->log(':memory usage before chunk load: ' . memory_get_usage(false) / 1024 . 'Kb');

                $this->filterSubset->setRows($this->row, $this->settings['chunk_size']);
                @$this->reader = $this->objReader->load($this->filename, 'CP1251');

                $this->log(':memory usage after chunk load: ' . memory_get_usage(false) / 1024 . 'Kb');

                $this->readDataInChunk();

                $this->log(':memory usage after reading data: ' . memory_get_usage(false) / 1024 . 'Kb');

                $this->reader->disconnectWorksheets();
                unset($this->reader);
                $this->log(':memory usage after unset: ' . memory_get_usage(false) / 1024 . 'Kb');
                gc_collect_cycles();
            }

            gc_disable();
        }
    }

    protected function checkSheet()
    {

    }

    /**
     * @param $settings array Price settings
     *
     * @return array|bool parsed articles or false
     * @throws Exception
     * @throws PHPExcel_Exception
     * @throws PHPExcel_Reader_Exception
     * @throws waException
     */
    protected function readPrice()
    {
        $this->log('trying to load file ' . $this->filename);
        @$this->reader = $this->objReader->load($this->filename, $this->getXlsEncoding());
        $this->log(':memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        if (!$this->reader->sheetNameExists($this->sheet_name)) {
            $sheets = array();
            foreach ($this->reader->getAllSheets() as $sheet) {
                $sheets[] = $sheet->getCodeName();
            }
            $this->error = 'error: sheet with given name found. sheets list: ' . implode(', ', $sheets);
            $this->log($this->error);

            return false;
        }

        if ($this->settings['column_article']) {
            $this->sheet = $this->reader->getSheetByName($this->sheet_name);

            $this->saveRowsData($this->sheet->getRowIterator(), $this->sheet->getHighestRow());
        }

//        unset($this->reader);
    }

    /**
     * reading price data from loaded chunk
     *
     * @param $row
     *
     * @throws PHPExcel_Exception
     * @throws waException
     */
    protected function readDataInChunk()
    {
        $this->sheet = $this->reader->getSheetByName($this->sheet_name);
        $this->stop = true;
        $this->empty_rows = $this->settings['empty_rows'];
        $end_row = $this->row + $this->settings['chunk_size'];
        for (; $this->row < $end_row; $this->row++) {
            try {
                $article = $this->getArticle();
                if ($article) {
                    $this->empty_rows = $this->settings['empty_rows'];
                    $row_data = $this->getRowData($article);
                    $this->supplier_article[$article] = $row_data + $this->additional_fields;
                } else {
                    $this->log("skip row (no article): " . $this->row);
                    $this->empty_rows--;
                }

                if (!$this->empty_rows) { // 50 empty articles
                    $this->stop = true;
                    break;
                }
                $this->stop = false;
            } catch (waException $ex) {
                $this->error = $ex->getMessage();
                $this->log("error: " . $ex->getMessage());
                throw $ex;
            }
        }
        if (!$this->saveToDataBase()) {
            $this->stop = true;
        }

    }

    protected function getCellValue($cell)
    {
        $cell .= $this->row;

        $excel_cell = $this->sheet->getCell($cell, false);
        $cell_value = $excel_cell ? $excel_cell->getValue() : '';

        return trim(strstr($cell_value, '=') ? $excel_cell->getOldCalculatedValue() : $cell_value);
    }

    public function __destruct()
    {
        unset($this->reader, $this->objReader, $this->filterSubset);
    }

    protected function letterToNumber($letter)
    {
        return $letter;
    }
}
