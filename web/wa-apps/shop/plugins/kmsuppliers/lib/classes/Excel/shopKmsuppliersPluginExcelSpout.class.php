<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 5/27/16
 * Time: 12:41 PM
 */
//use Box\Spout\Reader\ReaderFactory;
//use Box\Spout\Common\Type;

class shopKmsuppliersPluginExcelSpout extends shopKmsuppliersPluginExcel
{
    /** @var  \Box\Spout\Reader\XLSX\Sheet */
    protected $sheet;

    protected function autoloadClasses()
    {
//        waAutoload::getInstance()->unregister();
        require_once 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/Spout/Autoloader/autoload.php';
//        waAutoload::getInstance()->add(
//            array(
//                'ReaderFactory' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/Spout/Reader/ReaderFactory.php',
//                'Type' => 'wa-apps/shop/plugins/kmsuppliers/lib/vendor/Spout/Common/Type.php',
//                'Sheet' => 'wa-apps/shop/kmsuppliers/lib/vendor/Spout/Reader/XLSX/Sheet.php',
//                'SheetIterator' => 'wa-apps/shop/kmsuppliers/lib/vendor/Spout/Reader/XLSX/SheetIterator.php',
//            )
//        );
    }

    public function read()
    {
        $this->log('::START PRICE READING:: ' . $this->filename);
        $this->log(':memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        try {
            $this->reader = Box\Spout\Reader\ReaderFactory::create(Box\Spout\Common\Type::XLSX);
            $this->setEncoding();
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
        $this->reader->open($this->filename);
        $this->log('file loaded! :memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');

        foreach ($this->reader->getSheetIterator() as $this->sheet) {
            $name = $this->sheet->getName();
            if (in_array($name, $this->settings['sheet'], true)) {
                $this->readSheet();
            } else {
                $this->log(sprintf('skip sheet %s', $name));
            }
        }

        $this->reader->close();
    }

    protected function readSheet()
    {
        $this->saveRowsData($this->sheet->getRowIterator());
    }
}
