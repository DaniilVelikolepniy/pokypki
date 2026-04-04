<?php
$m = new waModel();

try {
    $m->query('ALTER TABLE `shop_category_products` ADD INDEX `kmsuppliers_product_id` (`product_id`)');
} catch (waException $ex) {

}

try {
    $m->query('ALTER TABLE `shop_kmsuppliers_import_log` ADD INDEX `supplier_sku_id_index` (`supplier_sku_id`)');
} catch (waException $ex) {

}
