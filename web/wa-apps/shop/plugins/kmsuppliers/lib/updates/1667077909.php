<?php

$path = wa()->getAppPath('plugins/kmsuppliers/', 'shop');

try {
    waFiles::delete($path . 'lib/actions/supplier/shopKmsuppliersPluginSupplierCsvbindUpload.controller.php');
} catch (Exception $ex) {
    waLog::log($ex->getMessage(), 'kmsuppliers/update.log');
    return false;
}