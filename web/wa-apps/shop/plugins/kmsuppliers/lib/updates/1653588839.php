<?php
$m = new waModel();

try {
    $m->exec('alter table shop_kmsuppliers_csvbind modify id int auto_increment');
    $m->exec('alter table shop_kmsuppliers_import modify id int auto_increment');
    $m->exec('alter table shop_kmsuppliers_import_history modify id int auto_increment');
    $m->exec('alter table shop_kmsuppliers_sku modify id int auto_increment');
    $m->exec('alter table shop_kmsuppliers_supplier modify id int auto_increment');
} catch (waException $exception) {
    waLog::log($exception->getMessage(), 'kmsuppliers/update.log');
}