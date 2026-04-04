<?php

class shopKmsuppliersPluginSupplierPriceUploadController extends waJsonController
{
    /**
     * @throws waException
     * @throws waRightsException
     */
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $error = array();
        $original_name = $name = "";
        $this->getStorage()->close();
        $file = waRequest::file('supplier-price');
        $remote_file = waRequest::post('url', false);
        $supplier_id = waRequest::post('supplier_id', false, 'int');

        $sm = new shopKmsuppliersPluginSupplierModel();
        $splr = $sm->getById($supplier_id);
        $splr['settings'] = unserialize($splr['settings'], ['allowed_classes' => false]);
        $splr['data'] = json_decode($splr['data'], 1);

        $downloader = (new shopKmsuppliersPluginDownloaderService())->getDownloader($splr);
        if (!$downloader instanceof shopKmsuppliersPluginITransport) {
            $this->setError('Error in downloader. Info @ kmsuppliers/error.log.');

            return false;
        }

        @set_time_limit(0); // мало ли

        if (($downloader->isValid()) || ($file->count() && $file->error_code == UPLOAD_ERR_OK)) {
            $path = wa()->getTempPath('kmsuppliers/tobind/');
            waFiles::delete($path, true);
            waFiles::create($path, true);

            if (!$supplier_id) {
                $this->setError('Не передано идентификатора поставщика');

                return false;
            }

            if (!$splr) {
                $this->setError('Нет поставщика с таки идентификатором');

                return false;
            }

            if ($file->count() && $file->error_code == UPLOAD_ERR_OK) {
                try {
                    // special path just for upload prices before bind
                    $original_name = $file->name;
                    $name = $path . $original_name;
                    $file->moveTo($name);
                } catch (Exception $e) {
                    $this->errors = array(
                        'name'  => $file->name,
                        'error' => $e->getMessage(),
                    );
                }
            } else {
                $zip_enabled = extension_loaded('zip') && !empty($splr['settings']['zip']);
                if (!$downloader->getFile($path . '/' . $splr['filename'] . ($zip_enabled ? '.zip' : ''))) {
                    $this->setError('Ошибка загрузки: ', $downloader->getError());

                    return false;
                }
            }

            try {
                // save last upload time
                $splr['data']['last_upload_date'] = date("Y-m-d", time());
                $sm->updateById($supplier_id, array('data' => json_encode($splr['data'])));

                // read price file with supplier settings
// updating current
                $settings = new shopKmsuppliersPluginSettings();

                $detailed_log_name = $settings->isDetailedLog() ? '-supplier-' . $supplier_id : '';
                $splr['settings']['model'] = new shopKmsuppliersPluginSkuModel();
                $user_id = wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId();

                // check filename and unzip archives if exist
                $names = shopKmsuppliersPluginHelper::getSuppliersPriceFilename($splr, $path);
                if ($names) {
                    foreach ($names as $name) {
                            $articles = shopKmsuppliersPluginPriceReader::readPrice(
                            $splr['settings'],
                            $name,
                            array(
                                'supplier_id' => $supplier_id,
                                'creation'    => date('Y-m-d H:i:s'),
                                'user_id'     => $user_id,
                                'regenerate'  => waRequest::request('article_regenerate')
                            ),
                            $detailed_log_name
                        );

                        if ($articles['error']) {
                            $this->errors = 'Ошибка добавления в таблицу sku: ' . $articles['error'];
                        }

                        try {
                            waFiles::delete($name, true);
                        } catch (Exception $ex) {
                            shopKmsuppliersPluginHelper::log(
                                sprintf('Ошибка удаления файла %s: %s', $name, $ex->getMessage())
                            );
                        }
                    }
                } else {
//                    $this->errors = 'wrong file';
                    $this->errors = 'Неверный файл';
                }
            } catch (waException $ex) {
                $this->errors = $ex->getMessage();
            }
        } else {
            $this->errors = $file->getError($file->error);
        }

    }
}
