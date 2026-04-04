<?php

$m = new waModel();

try{
    $m->query("SELECT `other_fields` FROM shop_kmsuppliers_import_log");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_import_log ADD `other_fields` TEXT");
}

try{
    $m->query("SELECT `other_fields` FROM shop_kmsuppliers_import_skus");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_import_skus ADD `other_fields` TEXT");
}