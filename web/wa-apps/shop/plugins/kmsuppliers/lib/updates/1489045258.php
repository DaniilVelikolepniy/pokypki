<?php

$m = new waModel();

try {
    $m->query("SELECT default_sku FROM shop_kmsuppliers_import_skus");
} catch (waDbException $e) {
    $m->query(
        "ALTER TABLE `shop_kmsuppliers_import_skus` ADD `default_sku` SMALLINT(1) DEFAULT 0 AFTER `count`"
    );
}