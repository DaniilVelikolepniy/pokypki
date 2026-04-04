<?php

$m = new waModel();

try {
    $m->query("SELECT current_default FROM shop_kmsuppliers_import_log");
} catch (waDbException $e) {
    $m->query(
        "ALTER TABLE `shop_kmsuppliers_import_log` ADD `current_default` SMALLINT(1) DEFAULT 0 AFTER `current_status`"
    );
}