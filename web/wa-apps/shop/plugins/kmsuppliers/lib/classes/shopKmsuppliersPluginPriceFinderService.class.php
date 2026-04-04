<?php

/**
 * Загружает
 */
class shopKmsuppliersPluginPriceFinderService
{
    private $_detailed_log_filename;
    protected $supplier;
    protected $error;
    /**
     * @var array
     */
    protected $good;
    /**
     * @var array
     */
    protected $fail;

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
    public function getGood()
    {
        return $this->good;
    }

    /**
     * @return mixed
     */
    public function getFail()
    {
        return $this->fail;
    }

    /**
     * Устанавливаем начальные значения
     *
     * @param shopKmsuppliersPluginSupplierModel $supplier
     * @param bool                               $log
     *
     * @return $this
     */
    public function init($supplier, $log = false)
    {
        $this->error = '';
        $this->supplier = $supplier;
        $this->_detailed_log_filename = $log ? '-supplier-' . $this->supplier['id'] : '';

        return $this;
    }


    /**
     * @return bool
     */
    public function get()
    {
        try {
            $path = wa()->getTempPath(sprintf('kmsuppliers/%s/', date('Y-m-d')));

            shopKmsuppliersPluginHelper::log(
                'Getting file ' . $this->supplier['filename'] . ' for supplier ' . $this->supplier['name'],
                false
            );

            $downloader = (new shopKmsuppliersPluginDownloaderService())->getDownloader($this->supplier);
            if ($downloader instanceof shopKmsuppliersPluginITransport) {
                // пытаемся загрузить
                $names = '';
                $filename = $this->supplier['filename'] . (!empty($this->supplier['settings']['zip']) ? '.zip' : '');
                if ($downloader->isValid()) {
                    waFiles::create($path);
                    if ($downloader->getFile(sprintf('%s/%s', $path, $filename))) {
                        $names = [$path . '/' . $filename];
                        shopKmsuppliersPluginHelper::log(
                            'File downloaded and saved to ' . $path . '/' . $filename,
                            false
                        );
                    } else {
                        shopKmsuppliersPluginHelper::log(
                            'Error on file downloading from ' . $downloader->getUrl(),
                            false
                        );
                    }
                } else {
                    // check filenames and unzip
                    $names = shopKmsuppliersPluginHelper::getSuppliersPriceFilename($this->supplier, $path);
                }

                if ($names) {
                    $ind = 0;
                    // todo: refactor
                    foreach ($names as $name) {
                        $fileinfo = pathinfo($name);
                        $i = $this->supplier['id'] . '_' . $ind;
                        $this->good[$i] = $this->supplier + [
                                'filesize' => filesize($name),
                                'uploaded_filename' => $fileinfo['basename'],
                            ];
                        $ind++;
                    }

                    return true;
                }
            } else {
                shopKmsuppliersPluginHelper::log(
                    'Error in downloader. Info @ kmsuppliers/error.log.',
                    false
                );
            }

            $this->fail[] = $this->supplier + [
                    'filesize' => 0,
                    'uploaded_filename' => '',
                ];


//            $fi = pathinfo($item['filename']);
//
//            if (!empty($item['settings']['zip'])) {
//                $price_name = $path . "/" . $item['filename'] . '.zip';
//                if (file_exists($price_name)) {
//                    $suppliers[$id]['filesize'] = filesize($price_name);
//                } else {
//                    $suppliers[$id]['filesize'] = 0;
//                }
//            } elseif (!empty($item['settings']['filenames'])) {
//                $suppliers[$id]['filesize'] = 0;
//                foreach (waFiles::listdir($path) as $part_name) {
//                    $supplier_filename_regex = str_replace(
//                        array('\*', '\\\d'),
//                        array('.*', '\d{1}'),
//                        preg_quote($fi['filename'] . '_kms\d.' . $fi['extension'])
//                    );
//                    if (preg_match('/^' . $supplier_filename_regex . '$/su', $part_name)) {
//                        $suppliers[$id]['filesize'] = filesize($path . $part_name);
//                    }
//                }
//            } else {
//                $price_name = $path . "/" . $item['filename'];
//                if (file_exists($price_name)) {
//                    $suppliers[$id]['filesize'] = filesize($price_name);
//                } else {
//                    $suppliers[$id]['filesize'] = 0;
//                }
//            }

//            else {
//                unset($suppliers[$id]);
//            }
        } catch (Exception $ex) {
            $this->error = $ex->getMessage();
        }

        return false;
    }
}