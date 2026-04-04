<?php

$m = new waModel();

try {
    $m->query("SELECT markup_id FROM shop_kmsuppliers_import_skus");
} catch (waDbException $e) {
    $m->query(
        "ALTER TABLE `shop_kmsuppliers_import_skus` ADD `markup_id` INT(11) DEFAULT NULL AFTER `count`"
    );
}