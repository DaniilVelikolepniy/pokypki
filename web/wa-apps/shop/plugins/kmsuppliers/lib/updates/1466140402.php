<?php

$m = new waModel();

try {
    $m->query("SELECT other_fields FROM shop_kmsuppliers_import_current");
} catch (waDbException $e) {
    $m->query(
        "ALTER TABLE `shop_kmsuppliers_import_current` ADD `other_fields` TEXT AFTER `count`"
    );
}