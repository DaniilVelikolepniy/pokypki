
<?php

$m = new waModel();

try{
    $m->query("SELECT `data` FROM shop_kmsuppliers_supplier");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_supplier ADD `data` TEXT");
}