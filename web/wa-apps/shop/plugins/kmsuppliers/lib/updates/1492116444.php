<?php

$app_settings_model = new waAppSettingsModel();
$stock_id = json_decode($app_settings_model->get(array('shop', 'kmsuppliers'), 'stock_id', false), true);
if ($stock_id !== false && is_array($stock_id)) {
    $app_settings_model->set(array('shop', 'kmsuppliers'), 'stock_id', $stock_id[0]);
}

$import_settings_model = new shopKmsuppliersPluginImportSettingsModel();
$import_settings = $import_settings_model->getAll();
foreach ($import_settings as $import_setting) {
    if ($import_setting['name'] === 'stock_id') {
        $stock_id = json_decode($import_setting['value'], true);
        if (is_array($stock_id)) {
            $import_settings_model->updateByField(array(
                'import_id' => $import_setting['import_id'],
                'name' => 'stock_id'
            ), array(
                'value' => $stock_id[0]
            ));
        }
    }
}