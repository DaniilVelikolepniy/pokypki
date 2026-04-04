<?php

$app_settings_model = new waAppSettingsModel();
$stock_id = $app_settings_model->get(array('shop', 'kmsuppliers'), 'stock_id', false);
if ($stock_id !== false && is_numeric($stock_id)) {
    $stock_id = $app_settings_model->set(array('shop', 'kmsuppliers'), 'stock_id', json_encode(array($stock_id)));
}

$import_settings_model = new shopKmsuppliersPluginImportSettingsModel();
$import_settings = $import_settings_model->getAll();
foreach ($import_settings as $import_setting) {
    if ($import_setting['name'] === 'stock_id') {
        if (is_numeric($import_setting['value'])) {
            $import_settings_model->updateByField(array(
                'import_id' => $import_setting['import_id'],
                'name' => 'stock_id'
            ), array(
                'value' => json_encode(array($import_setting['value']))
            ));
        }
    }
}