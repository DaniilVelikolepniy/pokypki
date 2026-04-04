<?php

$m = new waModel();
$m->query("ALTER TABLE  `shop_kmsuppliers_import_current` CHANGE  `price`  `price` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_import_log` CHANGE  `current_purchase_price`  `current_purchase_price` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_import_log` CHANGE  `current_price`  `current_price` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_import_skus` CHANGE  `purchase_price`  `purchase_price` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_markup_rule` CHANGE  `fix_price`  `fix_price` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_markup_rule` CHANGE  `fix_markup`  `fix_markup` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_markup_rule` CHANGE  `percent_markup`  `percent_markup` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_markup_rule` CHANGE  `min_markup`  `min_markup` DECIMAL( 15, 4 ) NULL DEFAULT NULL");
$m->query("ALTER TABLE  `shop_kmsuppliers_markup_rule` CHANGE  `max_markup`  `max_markup` DECIMAL( 15, 4 ) NULL DEFAULT NULL");