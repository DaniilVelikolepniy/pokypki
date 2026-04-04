<?php

$m = new waModel();

try{
    $m->query("SELECT `enabled` FROM shop_kmsuppliers_markup");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_markup ADD `enabled` TINYINT(1) DEFAULT 1");
}