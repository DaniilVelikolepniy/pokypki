<?php

$model = new waModel();

try {
    $model->exec("ALTER TABLE `shop_seopage_page` ADD `no_mobile` INT(1) NOT NULL DEFAULT '0';");
} catch (waDbException $e) {
}