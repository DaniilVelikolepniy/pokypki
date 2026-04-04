<?php

$m = new waModel();

try{
    $m->query("SELECT `contact_id` FROM shop_kmsuppliers_supplier");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_supplier ADD `contact_id` INT(11) DEFAULT 0 AFTER `name`");
}
