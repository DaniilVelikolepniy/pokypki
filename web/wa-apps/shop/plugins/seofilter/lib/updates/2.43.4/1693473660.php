<?php

$model = new waModel();

try {
        $model->exec('ALTER TABLE `shop_seofilter_catalog_cache` ADD INDEX `have_in_stock_products` (`product_types_hash`, `have_in_stock_products`);');

        $model->exec('ALTER TABLE `shop_seofilter_catalog_cache` ADD INDEX `have_any_products` (`product_types_hash`, `have_any_products`);');
} catch (waException $e) {
}
