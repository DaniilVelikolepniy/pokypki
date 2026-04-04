<?php

$model = new waModel();

try {
    $model->exec("SELECT last_run FROM `shop_setbc_rule` WHERE 1");
} catch (waDbException $e) {
    $model->exec("ALTER TABLE `shop_setbc_rule` ADD `last_run` DATETIME NULL AFTER `sort`");
}
