<?php

$model = new waModel();

try {
    $model->exec("
        CREATE TABLE IF NOT EXISTS `shop_seofilter_disabled_extends` (
            `storefront` varchar(255) NOT NULL
        ) ENGINE=MyISAM COLLATE=utf8_general_ci;
    ");

    $model->exec("
        CREATE TABLE IF NOT EXISTS `shop_seofilter_disabled_links` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `storefront` varchar(255) NOT NULL,
            `category_id` int(9) NOT NULL DEFAULT 0,
            `filter_id` int(11) NOT NULL DEFAULT 0,
            `filter_url` varchar(255) NOT NULL DEFAULT '0',
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM COLLATE=utf8_general_ci;
    ");

    $model->exec("
        CREATE TABLE IF NOT EXISTS `shop_seofilter_group_links` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(255) NOT NULL,
            `storefront` varchar(255) NOT NULL,
            `category_id` int(9) NOT NULL DEFAULT 0,
            `filter_id` int(11) NOT NULL DEFAULT 0,
            `filter_url` varchar(255) NOT NULL DEFAULT '0',
            `sort` int(9) NOT NULL DEFAULT 0,
            `title_sort` int(9) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM COLLATE=utf8_general_ci;
    ");
} catch (waDbException $e) {
    waLog::log(get_class($e) . ': ' . $e->real_message . "\n\n" . $e->getTraceAsString(), 'shop/plugins/seofilter/install.log');
    throw $e;
}
