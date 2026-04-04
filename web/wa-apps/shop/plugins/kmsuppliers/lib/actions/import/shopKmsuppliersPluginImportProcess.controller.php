<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 25/02/15
 * Time: 15:26
 */
class shopKmsuppliersPluginImportProcessController extends waJsonController
{
    private $detailed_log_filename = '';

    public function preExecute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }
    }

    public function execute()
    {
        $step = waRequest::get('step', '', waRequest::TYPE_STRING_TRIM);

        if ($step) {
            $method = $step."Action";
            if (method_exists($this, $method)) {
                $this->{$method}();
            } else {
//                $this->errors = 'no such step';
                $this->errors = 'Нет такого обработчика для этого шага';
            }
        } else {
//            $this->errors = 'no step';
            $this->errors = 'Не передано нужного параметра';
        }
    }

    public function priceAction()
    {
        @set_time_limit(0);

        $memory_a = memory_get_usage(false);
        $time_a = time();

        $supplier_id = waRequest::post('supplier_id');
        $this->detailed_log_filename = waRequest::post('log', false) ? '-supplier-' . $supplier_id : '';

        $sm = new shopKmsuppliersPluginSupplierModel();
        $supplier = $sm->getById($supplier_id);
        if (!$supplier) {
            $this->errors = 'Нет поставщика с таким ID';

            return;
        }
        $supplier = $sm->extendSuppliers($supplier);

        $reader = new shopKmsuppliersPluginPriceReaderService();
        $ok = $reader
            ->init($supplier, waRequest::post('log', false), waRequest::post('filename', false))
            ->readAndSave();

        if ($ok) {
            $data = $reader->getResult();
//            wa()->event('kmsuppliers.import_price_uploaded', $data);

            $memory_b = memory_get_usage(false);
            $time_b = time();

            shopKmsuppliersPluginHelper::log(
                'Supplier #' . $supplier_id . ' - ' . $data . ' articles : '
                . (($memory_b - $memory_a) / 1024) . " Kb / " . date('s', $time_b - $time_a) . " sec",
                false
            );

            $this->response = $data;
        } else {
            shopKmsuppliersPluginHelper::log(
                'Supplier #' . $supplier_id . ' error: ' . $reader->getError(),
                false
            );

            $this->errors = $reader->getError();
        }
    }

    public function settingsAction()
    {
        shopKmsuppliersPluginHelper::log('======================', false);
        shopKmsuppliersPluginHelper::log('===== NEW IMPORT =====', false);

        $supplier_ids = waRequest::post('supplier_ids');
        if (!empty(waRequest::post('use_current_import_table'))) {
            $sm = new shopKmsuppliersPluginSupplierModel();
            $suppliers = $sm->getSuppliersInCurrentImport();
            $supplier_ids = array_keys($suppliers);
        }

        $settings = new shopKmsuppliersPluginSettings();
        $settings->updateData(waRequest::post('shop_kmsuppliers'));
        $import_id = shopKmsuppliersPluginImportModel::createImport($supplier_ids, $settings);

        shopKmsuppliersPluginHelper::log('Import #' . $import_id . '. Settings saved', false);

        $this->response = $import_id;
    }
}
