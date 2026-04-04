<?php
$m = new waModel();

try {
    $m->query('DELETE FROM shop_kmsuppliers_import_current');
} catch (waException $ex) {
}

