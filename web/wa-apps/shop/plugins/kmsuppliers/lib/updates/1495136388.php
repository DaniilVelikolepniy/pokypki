<?php

$m = new waModel();

try{
    $m->query("SELECT `order` FROM shop_kmsuppliers_supplier");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_supplier ADD `order` SMALLINT NOT NULL DEFAULT '0'");
}