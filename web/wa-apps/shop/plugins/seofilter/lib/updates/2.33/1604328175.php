<?php

$model = new waModel();

try {
    $model->exec('SELECT 1 FROM shop_seofilter_catalog_cache LIMIT 1');
} catch (Exception $e) {
    $model->exec('
CREATE TABLE `shop_seofilter_catalog_cache` (
	`product_types_hash` VARCHAR(40) NOT NULL COLLATE \'utf8_general_ci\',
	`category_id` INT(11) UNSIGNED NOT NULL,
	`filter_id` INT(11) UNSIGNED NOT NULL,
	`have_in_stock_products` TINYINT(4) NOT NULL,
	`have_any_products` TINYINT(4) NOT NULL,
	PRIMARY KEY (`product_types_hash`, `category_id`, `filter_id`) USING BTREE,
	INDEX `hash_category_in_stock_filter_id` (`product_types_hash`, `category_id`, `have_in_stock_products`, `filter_id`) USING BTREE,
	INDEX `hash_category_any_filter_id` (`product_types_hash`, `category_id`, `have_any_products`, `filter_id`) USING BTREE
)
COLLATE=\'utf8_general_ci\'
ENGINE=MyISAM
;
');

    $model->exec('
ALTER TABLE `shop_seofilter_filter`
	ADD INDEX `cache_join` (`feature_values_count`, `is_enabled`, `id`, `url`);
');

    $model->exec('
ALTER TABLE `shop_seofilter_filter_feature_value`
	DROP INDEX `filter_id`;
');

    $model->exec('
CREATE TABLE `shop_seofilter_catalog_cache_queue` (
	`product_types_hash` VARCHAR(40) NOT NULL COLLATE \'utf8_general_ci\',
	`category_id` INT(11) UNSIGNED NOT NULL,
	`filter_id` INT(11) UNSIGNED NOT NULL,
	`feature_values_count` TINYINT(3) UNSIGNED NOT NULL,
	`range_feature_values_count` TINYINT(3) UNSIGNED NOT NULL,
	INDEX `index` (`feature_values_count`, `product_types_hash`, `category_id`, `range_feature_values_count`, `filter_id`) USING BTREE
)
COLLATE=\'utf8mb4_general_ci\'
ENGINE=MyISAM
;
');

    $model->exec('
CREATE TABLE `shop_seofilter_catalog_cache_queue_param` (
	`product_types_hash` VARCHAR(40) NOT NULL COLLATE \'utf8_general_ci\',
	`category_id` INT(11) UNSIGNED NOT NULL,
	`name` VARCHAR(64) NOT NULL COLLATE \'utf8_general_ci\',
	`value` TEXT NULL COLLATE \'utf8_general_ci\',
	PRIMARY KEY (`product_types_hash`, `category_id`, `name`) USING BTREE
)
COLLATE=\'utf8_general_ci\'
ENGINE=MyISAM
;
');
}
