<?php
$m = new waModel();

try {
    $m->query('SELECT condition FROM shop_kmsuppliers_markup_rule');
} catch (waDbException $e) {
    $m->query(
        "ALTER TABLE `shop_kmsuppliers_markup_rule` ADD `condition` TEXT AFTER `markup_id`"
    );
}