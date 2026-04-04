<?php

$path = wa()->getAppPath('plugins/kmsuppliers/templates/actions/supplier/', 'shop');

try {
    waFiles::copy($path . 'SupplierCreate.html', $path . 'SupplierEdit.html');
    waFiles::delete($path . 'SupplierCreate.html');
    waFiles::delete(
        wa()->getAppPath('plugins/kmsuppliers/lib/actions/supplier/shopKmsuppliersPluginSupplierCreate.action.php',
        'shop')
    );
} catch (Exception $ex) {
    waLog::log($ex->getMessage(), 'kmsuppliers/update.log');
    return false;
}