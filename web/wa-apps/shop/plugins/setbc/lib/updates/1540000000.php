<?php

$model = new waModel();

try {
    $model->exec("SELECT group_id FROM `shop_setbc_rule` WHERE 1");
} catch (Exception $e) {
    $sql = 'ALTER TABLE `shop_setbc_rule` ADD `group_id` INT NOT NULL  DEFAULT 0 AFTER `id`';
    $model->exec($sql);

    $sql = 'CREATE TABLE IF NOT EXISTS `shop_setbc_group` (
            `id` int(32) NOT NULL AUTO_INCREMENT,
            `name` varchar(256) NOT NULL,
            `sort` int(32) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8';
    $model->exec($sql);

}