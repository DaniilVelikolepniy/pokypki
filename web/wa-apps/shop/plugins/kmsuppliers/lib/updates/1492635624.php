<?php

$m = new waModel();
$m->query("ALTER TABLE `shop_kmsuppliers_import_log` CHANGE `current_status` `current_status` SMALLINT(1)  NULL");
$m->query("ALTER TABLE `shop_kmsuppliers_import_log` CHANGE `current_available` `current_available` SMALLINT(1)  NULL");
try {
    $m->query("SELECT current_counts FROM `shop_kmsuppliers_import_log`");
} catch (waDbException $e) {
    $m->query("ALTER TABLE `shop_kmsuppliers_import_log` ADD `current_counts` VARCHAR(255) DEFAULT NULL AFTER `current_count`");
}

do {
    $rows = $m->query("SELECT 
                        l.current_count current_count, 
                        l.import_id import_id, 
                        l.product_sku_id product_sku_id, 
                        l.supplier_sku_id supplier_sku_id, 
                        s.value stock_id 
                      FROM shop_kmsuppliers_import_log l
                      LEFT JOIN shop_kmsuppliers_import_settings s ON s.import_id = l.import_id AND `name` = 'stock_id'
                      WHERE l.current_counts IS NULL
                      LIMIT 0, 500")->fetchAll();
    $new_values = array();
    foreach ($rows as $row) {
        if (($stock_info = json_decode($row['current_count'], true)) && is_array($stock_info)) {
            continue;
        }
        $stock_id = $row['stock_id'];
        $new_stock_info = json_encode(array($stock_id => $row['current_count']));
        $new_values[] = "({$row['product_sku_id']}, {$row['import_id']}, {$row['supplier_sku_id']}, '{$new_stock_info}')";
    }

    if ($new_values) {
        $m->query('INSERT INTO shop_kmsuppliers_import_log
                (product_sku_id, import_id, supplier_sku_id, current_counts)
                VALUES ' . implode(',', $new_values) . '
                ON DUPLICATE KEY UPDATE current_counts = VALUES(current_counts)');
    }
} while ($rows);

// настройки по-умолчанию
$app_settings_model = new waAppSettingsModel();
$stock_id = $app_settings_model->get(array('shop', 'kmsuppliers'), 'stock_id', false);
$new_stock_ids = array(0 => 0);
if ($stock_id !== false && is_numeric($stock_id)) {
    $new_stock_ids = array(0 => $stock_id);
    $app_settings_model->set(array('shop', 'kmsuppliers'), 'stock_ids', json_encode($new_stock_ids));
}

// настройки для каждого импорта
$import_settings_model = new shopKmsuppliersPluginImportSettingsModel();
$import_settings = $import_settings_model->getAll();
foreach ($import_settings as $import_setting) {
    if ($import_setting['name'] === 'stock_id') {
        if (is_numeric($import_setting['value'])) {
            $import_settings_model->updateByField(array(
                'import_id' => $import_setting['import_id'],
                'name'      => 'stock_ids',
            ), array(
                'value' => json_encode(array($import_setting['value'])),
            ));
        }
    }
}

// настройки для каждого поставщика (копия из по-умолчанию)
$sm = new shopKmsuppliersPluginSupplierModel();
$suppliers = $sm->getAll('id');
foreach ($suppliers as $supplier) {
    $settings = unserialize($supplier['settings'], ['allowed_classes' => false]);
    if (!isset($settings['stock_ids'])) {
        $settings['stock_ids'] = $new_stock_ids;
        $sm->updateById($supplier['id'], array('settings' => serialize($settings)));
    }
}