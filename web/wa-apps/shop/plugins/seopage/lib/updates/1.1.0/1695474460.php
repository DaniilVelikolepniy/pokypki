<?php

$model = new waModel();

try {
    $model->exec("ALTER TABLE `shop_seopage_page_content` ADD `use_smarty_in_name` INT(1) NOT NULL DEFAULT '1';");
    $model->exec("ALTER TABLE `shop_seopage_page_content` ADD `use_link_canonical` INT(1) NOT NULL DEFAULT '1';");
} catch (waDbException $e) {
}
