<?php
$m = new waModel();

try {
    $m->exec("SELECT * FROM shop_kmsuppliers_import_history");
} catch (waException $ex) {
    $m->exec("CREATE TABLE `shop_kmsuppliers_import_history` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `import_id` int(11) NOT NULL,
  `supplier_sku_id` int(11) NOT NULL,
  `price` decimal(15,4) DEFAULT NULL,
  `count` varchar(100) DEFAULT '',
  `other_fields` text,
  `row` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `import_id` (`import_id`,`supplier_sku_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;");
}