<?php

class shopKmsuppliersPluginImportCli extends waCliController
{
    /**
     * @var shopKmsuppliersPlugin $plugin
     */
    private $plugin;
    /**
     * @var shopKmsuppliersPluginSupplierModel
     */
    private $sm;
    /**
     * @var shopKmsuppliersPluginImportCurrentModel
     */
    private $icm;
    /**
     * @var shopKmsuppliersPluginImportModel
     */
    private $im;
    /**
     * @var shopKmsuppliersPluginImportLogModel
     */
    private $il;
    /**
     * @var integer
     */
    private $import_id;

    /**
     * @var shopKmsuppliersPluginSettings
     */
    private $settings;

    /**
     * @var shopKmsuppliersPluginSettingsProfile
     */
    private $settingsProfile;

    /**
     * @var array
     */
    private $supplierToImport = [];

    /**
     * @var false|resource
     */
    private $fp;

    /**
     * @var string
     */
    private $lockFile;

    /**
     * @throws waException
     */
    public function preExecute()
    {
        $this->plugin = shopKmsuppliersPlugin::getInstance();
        $this->sm = new shopKmsuppliersPluginSupplierModel();
        $this->icm = new shopKmsuppliersPluginImportCurrentModel();
        $this->il = new shopKmsuppliersPluginImportLogModel();
        $this->im = new shopKmsuppliersPluginImportModel();

        $this->lockFile = wa()->getTempPath('kmsuppliers') . '/cli_import.in_process';

        $force = waRequest::param('force');
        if ($force) {
            $this->lockFile .= $force;
        }

        file_put_contents($this->lockFile, date('Y-m-d H:i:s'));
        $this->fp = fopen($this->lockFile, 'r');
    }

    public function __destruct()
    {
        if (is_resource($this->fp)) {
            fclose($this->fp);
        }
    }

    public function execute($params = null)
    {
        $this->settings = new shopKmsuppliersPluginSettings();
        if (empty($this->settings['cli']['enable'])) {
            return 0;
        }

        wa()->event('kmsuppliers.new_import_prepare');

        $content = file_get_contents($this->lockFile);

        if (is_resource($this->fp) && !flock($this->fp, LOCK_EX | LOCK_NB)) {
            shopKmsuppliersPluginHelper::log(
                sprintf('===== CLI IMPORT IS ALREADY RUNNING. Started at %s =====', $content),
                false
            );

            return 1;
        }

        shopKmsuppliersPluginHelper::log('==========================', false);
        shopKmsuppliersPluginHelper::log('===== NEW CLI IMPORT =====', false);

        sleep(10);

        $actions = waRequest::param();

        $this->settingsProfile = $this->settings;
        if (!empty($actions['profile']) && (new shopKmsuppliersPluginSettingsProfileModel())->getById(
                (int) $actions['profile']
            )) {
            $this->settingsProfile = new shopKmsuppliersPluginSettingsProfile((int) $actions['profile']);
            unset($actions['profile']);
        }

        if (!empty($actions['suppliers'])) {
            $this->supplierToImport = explode(',', $actions['suppliers']);
            unset($actions['suppliers']);
        }

        $import_id = 0;
        if (!empty($actions['import'])) {
            $import_id = (int) $actions['import'];
            unset($actions['import']);
        }

        shopKmsuppliersPluginHelper::log(
            sprintf(
                'Using %s settings',
                $this->settingsProfile instanceof shopKmsuppliersPluginSettingsProfile ? 'profile' : 'default'
            ),
            false
        );

//        $this->import_id = 536;

        try {
            if (!$actions) {
                $this->doImport();
                $this->applyImport();

                if (!empty($this->settings['cli']['mail_to'])) {
                    $this->sendEmail($this->settings['cli']['mail_to']);
                }
            } else {
                if (in_array('do', $actions, true)) {
                    // нельзя сразу откатывать
                    if ($pos = array_search('revert', $actions)) {
                        unset($actions[$pos]);
                    }
                    $this->doImport();
                }

                if (!$this->import_id && $import_id) {
                    $this->import_id = $import_id;
                }

                if (in_array('apply', $actions, true)) {
                    // нельзя применять и сразу откатывать
                    if ($pos = array_search('revert', $actions)) {
                        unset($actions[$pos]);
                    }
                    if ($this->import_id) {
                        $this->applyImport();
                    } else {
                        shopKmsuppliersPluginHelper::log('no import id for apply', false);
                    }
                }

                if (in_array('revert', $actions, true)) {
                    if ($this->import_id) {
                        $this->revertImport();
                    } else {
                        shopKmsuppliersPluginHelper::log('no import id for revert', false);
                    }
                }
            }
        } catch (waException $ex) {
            shopKmsuppliersPluginHelper::log($ex->getMessage());
        }

        $this->plugin->saveSettings(['last_cli' => time()]);

        shopKmsuppliersPluginHelper::log('==========================', false);

        if (is_resource($this->fp)) {
            flock($this->fp, LOCK_UN);
            fclose($this->fp);
        }
        @unlink($this->lockFile);

        return 0;
    }

    /**
     * @param $to
     */
    private function sendEmail($to)
    {
        if (!$this->import_id) {
            return;
        }
        $validator = new waEmailValidator();
        if (!$validator->isValid($to)) {
            return;
        }
        try {
            $import = $this->im->getById($this->import_id);
            $all_suppliers = $this->sm->getAll('id');
            $suppliers = unserialize($import['suppliers'], ['allowed_classes' => false]);
            $suppliers_names = [];
            if (is_array($suppliers)) {
                foreach ($suppliers as $sk => $s) {
                    if (!array_key_exists($s, $all_suppliers)) {
                        continue;
                    }
                    $suppliers_names[] = '<li>' . $all_suppliers[$s]['name'] . '</li>';
                }
            }
            $suppliers_names = implode('', $suppliers_names);
            $total_articles = $this->il->countByField('import_id', $this->import_id);
            $html = <<<HTML
<p>Обновление #{$import['id']} от {$import['create_datetime']}</p>
<p>Обработаны поставщики:</p>
<ul>
    {$suppliers_names}
</ul>
<p>Количество обновленных артикулов: {$total_articles}</p>
HTML;

            $message = new waMailMessage(
                'Новое обновление из прайсов поставшиков',
                $html
            );
            $message->setTo($to);
            if ($message->send()) {
                shopKmsuppliersPluginHelper::log("Mail sent to {$to}", false);
            }
        } catch (Exception $ex) {
            shopKmsuppliersPluginHelper::log($ex->getMessage(), false);
        }
    }

    /**
     * Подготавливаем импорт
     *
     * @throws waException
     */
    private function doImport()
    {
        shopKmsuppliersPluginHelper::log('===== DO IMPORT =====', false);

        $to_log_or_not_to_log = $this->plugin->getSettings('log');
        $suppliers_ids_to_import = [];

        shopKmsuppliersPluginHelper::log('Import started!', false);

        $remote_suppliers = $this->sm->getRemoteSuppliers();

        // скачиваем файлы поставщиков
        $finder = new shopKmsuppliersPluginPriceFinderService();
        foreach ($remote_suppliers as $id => $supplier) {
            if ($this->supplierToImport && !in_array($supplier['id'], $this->supplierToImport)) {
                unset($remote_suppliers[$id]);

                continue;
            }

            if (!$finder->init($supplier)->get()) {
                shopKmsuppliersPluginHelper::log($finder->getError(), false);
                unset($remote_suppliers[$id]);
            }
        }

        // reset temp table with current prices data
        $this->icm->resetCurrentImport();

        wa()->event('kmsuppliers.import_start', $remote_suppliers);

        // читаем скаченные файлы
        $reader = new shopKmsuppliersPluginPriceReaderService();
        foreach ($remote_suppliers as $i => $supplier) {
            $done = $reader
                ->init($supplier, $to_log_or_not_to_log)
                ->readAndSave();

            if ($done) {
                $suppliers_ids_to_import[] = $supplier['id'];
            } else {
                shopKmsuppliersPluginHelper::log($reader->getError(), false);
                unset($remote_suppliers[$i]);
            }
        }

        if (empty($remote_suppliers)) {
            shopKmsuppliersPluginHelper::log('No suppliers', false);

            return;
        }

        // сохраняем настройки
        $this->import_id = shopKmsuppliersPluginImportModel::createImport(
            $suppliers_ids_to_import,
            $this->settingsProfile
        );

        if (!$this->import_id) {
            return;
        }

        shopKmsuppliersPluginHelper::log('Import #' . $this->import_id . '. Settings saved', false);

        // и начинаем импрот
        shopKmsuppliersPluginHelper::log('Import #' . $this->import_id . '. Started!', false);
        $import = new shopKmsuppliersPluginImportService(
            new shopKmsuppliersPluginImportStorage(
                [
                    'memory_a' => memory_get_usage(false),
                    'time_a' => time(),
                    'import' => $this->im->getById($this->import_id),
                ]
            )
        );
        while (!$import->ready()) {
            if (!$import->start()) {
                throw new waException(
                    'Ошибка в процессе импорта. Смотрите логи.' . $import->getStorage()->errors,
                    false
                );
            }
        }
        $import->finish();
        shopKmsuppliersPluginHelper::log('Import #' . $this->import_id . '. Finished!', false);
    }

    /**
     * @throws waException
     */
    private function applyImport()
    {
        if (!$this->import_id) {
            return;
        }

        shopKmsuppliersPluginHelper::log('===== APPLY IMPORT =====', false);

        shopKmsuppliersPluginHelper::log('Applying cli import #' . $this->import_id, false);
        $saver = new shopKmsuppliersPluginImportSave(
            new shopKmsuppliersPluginApplyStorage(
                [
                    'memory_a' => memory_get_usage(false),
                    'time_a' => time(),
                    'import_id' => $this->import_id,
                ]
            )
        );

        $saver->start();
        while (!$saver->ready()) {
            if (!$saver->step()) {
                throw new waException(
                    'Ошибка в процессе применения импорта. Смотрите логи.' . $saver->getStorage()->errors,
                    false
                );
            }
        }
        $saver->finish();
    }

    /**
     * @throws waException
     */
    private function revertImport()
    {
        if (!$this->import_id) {
            return;
        }

        shopKmsuppliersPluginHelper::log('===== REVERT IMPORT =====', false);

        shopKmsuppliersPluginHelper::log('Reverting cli import #' . $this->import_id, false);
        $reverter = new shopKmsuppliersPluginImportRevert(
            new shopKmsuppliersPluginApplyStorage(
                [
                    'memory_a' => memory_get_usage(false),
                    'time_a' => time(),
                    'import_id' => $this->import_id,
                ]
            )
        );

        $reverter->start();
        while (!$reverter->ready()) {
            if (!$reverter->step()) {
                throw new waException(
                    'Ошибка в процессе отмены импорта. Смотрите логи.' . $reverter->getStorage()->errors,
                    false
                );
            }
        }
        $reverter->finish();
    }
}
