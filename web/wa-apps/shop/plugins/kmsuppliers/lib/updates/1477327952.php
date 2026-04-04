<?php

$m = new waModel();

try {
    $m->exec("ALTER TABLE  `shop_kmsuppliers_import` CHANGE  `suppliers`  `suppliers` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL");
} catch (waDbException $e) {
}
