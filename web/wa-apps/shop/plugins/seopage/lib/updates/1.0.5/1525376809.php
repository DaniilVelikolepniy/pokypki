<?php

$model = new waModel();

try {
    $model->exec("ALTER TABLE `shop_seopage_page` ADD `sort` INT(9) NOT NULL DEFAULT '0';");
} catch (waDbException $e) {
}