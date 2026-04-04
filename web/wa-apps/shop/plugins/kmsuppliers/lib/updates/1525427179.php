<?php
$m = new waModel();

try {
    $m->exec("SELECT * FROM shop_kmsuppliers_csvbind");
} catch (waException $ex) {
    $m->exec("CREATE TABLE `shop_kmsuppliers_csvbind` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL,
  `article` varchar(300) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL DEFAULT '',
  `shop_id` varchar(300) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `supplier_id` (`supplier_id`,`article`),
  KEY `shop_id` (`shop_id`)
) ENGINE=MyISAM AUTO_INCREMENT=29 DEFAULT CHARSET=utf8;");
}