<?php

/**
 * Читает файл поставщика и сохраняет артикулы во временную таблицу
 */
class shopKmsuppliersPluginPriceReaderService
{
    private   $_filename;
    private   $_detailed_log_filename;
    protected $supplier;
    protected $error;
    protected $result;

    /**
     * @var shopKmsuppliersPluginImportCurrentModel
     */
    private $import_current_model;

    /**
     * @return mixed
     */
    public function getSupplier()
    {
        return $this->supplier;
    }

    /**
     * @return mixed
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * @return mixed
     */
    public function getResult()
    {
        return $this->result;
    }

    /**
     * Устанавливаем начальные значения
     *
     * @param shopKmsuppliersPluginSupplierModel  $supplier
     * @param                                     $filename
     * @param bool                                $log
     *
     * @return $this
     */
    public function init($supplier, $log = false, $filename = '')
    {
        $this->error = '';
        $this->supplier = $supplier;
        $this->_filename = $filename ?: $supplier['filename'];
        $this->_detailed_log_filename = $log ? '-supplier-' . $this->supplier['id'] : '';

        return $this;
    }

    public function getImportCurrentModel()
    {
        if ($this->import_current_model === null) {
            $this->import_current_model = new shopKmsuppliersPluginImportCurrentModel();
        }

        return $this->import_current_model;
    }

    public function readAndSave()
    {
        // если это урл - сначала скачаем
        $memory_a = memory_get_usage(false);
        $time_a = time();

        try {
            $this->result = $this->saveSupplierSkus();
        } catch (Exception $ex) {
            shopKmsuppliersPluginHelper::log(
                'Error: ' . $ex->getMessage(),
                $this->_detailed_log_filename
            );

            $this->error = $ex->getMessage();
        }

        $memory_b = memory_get_usage(false);
        $time_b = time();

        $result = [
            'count' => $this->result,
            'errors' => $this->error,
        ];
        wa()->event('kmsuppliers.import_price_uploaded', $result);

        if ($this->error) {
            shopKmsuppliersPluginHelper::log(
                'Supplier ' . $this->supplier['name'] . ' error: ' . $this->error . ' : '
                . (($memory_b - $memory_a) / 1024) . " Kb / " . date('s', $time_b - $time_a) . " sec",
                false
            );

            return false;
        }

        shopKmsuppliersPluginHelper::log(
            'Supplier #' . $this->supplier['name'] . ' - ' . $this->result . ' articles : '
            . (($memory_b - $memory_a) / 1024) . " Kb / " . date('s', $time_b - $time_a) . " sec",
            false
        );

        return true;
    }

    /**
     * @return bool|int
     * @throws waException
     */
    private function saveSupplierSkus()
    {
        if ($this->supplier && $this->supplier['enable'] && !$this->supplier['delete']) {

            shopKmsuppliersPluginHelper::log(
                'Supplier file processing: ' . $this->supplier['name'],
                $this->_detailed_log_filename
            );

            $path = wa()->getTempPath(sprintf('kmsuppliers/%s/', date('Y-m-d')));

            if ($names = shopKmsuppliersPluginHelper::getSuppliersPriceFilename($this->supplier, $path, '', false)) {
                $price_name = $this->checkFileNameMatchPriceName($names);
            } else {
                throw new waException('Not found file ' . $this->supplier['filename'] . ' in ' . $path);
            }

            shopKmsuppliersPluginHelper::log(
                'trying to open file ' . $price_name,
                $this->_detailed_log_filename
            );

            if ($price_name && file_exists($price_name)) {
                shopKmsuppliersPluginHelper::log('file exist', $this->_detailed_log_filename);
                // todo: похоже можно перенести внутрь класса shopKmsuppliersPluginExcel
                $this->supplier['settings']['model'] = $this->getImportCurrentModel();

                // trying to read price
                $result = shopKmsuppliersPluginPriceReader::readPrice(
                    $this->supplier['settings'],
                    $price_name,
                    [
                        'supplier_id' => $this->supplier['id'],
                    ],
                    $this->_detailed_log_filename
                );

                // update unrelated new articles from just uploaded price
                shopKmsuppliersPluginHelper::log(
                    'Get unrelated new articles for all suppliers from just uploaded price and save it',
                    false
                );
                $updated = (new shopKmsuppliersPluginSkuModel())->updateFromPrice((int) $this->supplier['id']);
                shopKmsuppliersPluginHelper::log(
                    sprintf("Updated rows all suppleirs from current prices: %d", $updated->affectedRows()),
                    false
                );

                try {
                    waFiles::delete($price_name, true);

                    shopKmsuppliersPluginHelper::log(
                        sprintf('File %s deleted', $price_name),
                        false
                    );
                } catch (Exception $ex) {
                    shopKmsuppliersPluginHelper::log(
                        sprintf('Ошибка удаления файла %s: %s', $price_name, $ex->getMessage()),
                        false
                    );
                }

                if (!empty($result['error'])) {
                    $this->error = $result['error'];

                    return false;
                }

                shopKmsuppliersPlugin::getInstance()->getSettings();
                shopKmsuppliersPlugin::getInstance()->saveSettings(
                    ['last_update_current_import_table' => date('Y-m-d H:i:s')]
                );

                shopKmsuppliersPluginHelper::log(
                    "found articles in file: " . $result['count'],
                    $this->_detailed_log_filename
                );

//                waFiles::delete($price_name);

                return $result['count'];
            }

            shopKmsuppliersPluginHelper::log(
                'Not found file ' . $this->supplier['filename'] . ' in ' . $path,
                $this->_detailed_log_filename
            );

//                return array('errors' => 'no file for this supplier');

            $this->error = 'не найден файл для этого поставщика';

            return false;
        }

        shopKmsuppliersPluginHelper::log('file not exists or no names found', $this->_detailed_log_filename);

//        return array('errors' => 'no supplier with such id');
        $this->error = 'нет поставщика с таким идентификтором';

        return false;
    }

    /**
     * todo: вообще надо объединить с \shopKmsuppliersPluginHelper::getSuppliersPriceFilename
     *
     * @param $filenames array
     *
     * @return string|bool
     */
    private function checkFileNameMatchPriceName($filenames)
    {
        $multi_filenames = !empty($this->supplier['settings']['filenames']);
        $price_name = false;

        // на случай если там маска
        $supplier_filename_regex = str_replace(
            '\*',
            '.+',
            preg_quote($this->supplier['filename'])
        );
        // вдруг у нас несколько файлов
        if ($multi_filenames) {
            $filename_parsed = pathinfo($this->supplier['filename']);
            $supplier_filename_regex = str_replace(
                '\\\d',
                '[0-9]{1}',
                preg_quote($filename_parsed['filename'] . '_kms\d.' . $filename_parsed['extension'])
            );
        }
        // wtf https://yadi.sk/i/m5a0jsw6xQxo5
        $supplier_filename_regex = shopKmsuppliersPluginHelper::replaceDiacritic($supplier_filename_regex);

        foreach ($filenames as $name) {
            $fi = pathinfo($name);
            if (preg_match('/^' . $supplier_filename_regex . '$/su', $fi['basename'])) {
                if (!$multi_filenames) {
                    $price_name = $name;
                    break;
                }
                // если несколько файлов, ты нужно еще понять, какой файл, чтобы каждый раз первый попашийся под маску не брать
                if ($multi_filenames && $this->_filename === $fi['basename']) {
                    $price_name = $name;
                    break;
                }
            }
        }

        return $price_name;
    }
}