<?php

$supplierModel = new shopKmsuppliersPluginSupplierModel();
$total = 0;
$suppliers = $supplierModel->getAllSuppliers(0, 1000, $total);

foreach ($suppliers as $supplier) {
    if (isset($supplier['settings']['advanced']['count_cut_words'])) {
        $supplier['settings']['advanced']['count_cut_words'] = str_replace(
            ',',
            PHP_EOL,
            $supplier['settings']['advanced']['count_cut_words']
        );
    }

    $supplierModel->updateById($supplier['id'], ['settings' => serialize($supplier['settings'])]);
}
