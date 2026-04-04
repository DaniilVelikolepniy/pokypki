<?php

$app_settings_model = new waAppSettingsModel();
$exclude_set_id = $app_settings_model->get(
    ['shop', 'kmsuppliers'],
    'exclude_set_id',
    '0'
);

if (!is_array(json_decode($exclude_set_id, true))) {
    $app_settings_model->set(
        ['shop', 'kmsuppliers'],
        'exclude_set_id',
        json_encode([$exclude_set_id])
    );

    $import_settings_model = new shopKmsuppliersPluginImportSettingsModel();
    $import_settings = $import_settings_model->getAll();
    foreach ($import_settings as $import_setting) {
        if ($import_setting['name'] === 'exclude_set_id') {
            $exclude_set_id = !empty($import_setting['value'])
                ? [$import_setting['value']]
                : ['0'];
            $import_settings_model->updateByField(
                [
                    'import_id' => $import_setting['import_id'],
                    'name'      => 'exclude_set_id',
                ],
                [
                    'value' => json_encode($exclude_set_id),
                ]
            );
        }
    }
}