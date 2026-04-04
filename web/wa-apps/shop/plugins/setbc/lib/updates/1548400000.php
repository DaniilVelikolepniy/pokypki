<?php
$model = new waModel();
try {
    $model->exec("SELECT `status` FROM `shop_setbc_rule` WHERE 1");
} catch (Exception $e) {
    $model->exec('ALTER TABLE `shop_setbc_rule` ADD `status` BOOLEAN NOT NULL DEFAULT TRUE AFTER `mode`');
}