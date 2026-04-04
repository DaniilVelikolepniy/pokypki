<?php

$model = new waModel();

$model->exec('
ALTER TABLE `shop_seofilter_default_template`
	CHANGE COLUMN `storefront` `storefront` VARCHAR(150) NOT NULL COLLATE \'utf8_general_ci\' FIRST,
	CHANGE COLUMN `name` `name` VARCHAR(64) NOT NULL COLLATE \'utf8_general_ci\' AFTER `storefront`;
');

$model->exec('
ALTER TABLE `shop_seofilter_productfilters_settings`
	CHANGE COLUMN `storefront` `storefront` VARCHAR(150) NOT NULL COLLATE \'utf8_general_ci\' FIRST;
');

$model->exec('
ALTER TABLE `shop_seofilter_storefront_fields_values`
	CHANGE COLUMN `storefront` `storefront` VARCHAR(150) NOT NULL COLLATE \'utf8_general_ci\' FIRST;
');

$utf8mb4_support = $model
    ->query('SHOW COLLATION WHERE Charset = \'utf8mb4\' AND Collation = \'utf8mb4_general_ci\'')
    ->fetchAssoc();

if ($utf8mb4_support) {
    $tables_to_convert = [
        'shop_seofilter_basic_settings',
        'shop_seofilter_default_template',
        'shop_seofilter_filter_field_value',
        'shop_seofilter_filter_personal_rule',
        'shop_seofilter_productfilters_settings',
        'shop_seofilter_storefront_fields_values',
    ];

    foreach ($tables_to_convert as $table) {
        $table_status = $model->query("SHOW TABLE STATUS where name = '{$table}'")->fetchAssoc();
        if ($table_status && $table_status['Collation'] !== 'utf8mb4_general_ci') {
            try {
                $model->exec("
	ALTER TABLE `{$table}`
		COLLATE='utf8mb4_general_ci',
		CONVERT TO CHARSET utf8mb4;
	");
            } catch (Exception $e) {
            }
        }
    }
}
