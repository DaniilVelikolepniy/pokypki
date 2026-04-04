<?php

$supplierModel = new shopKmsuppliersPluginSupplierModel();
$total = 0;
$suppliers = $supplierModel->getAllSuppliers(0, 1000, $total);

foreach ($suppliers as $supplier) {
    $prices = [];

    if (!empty($supplier['settings']['column_primary_price']) && !empty($supplier['settings']['advanced']['use_prices_price'])) {
        $prices[] = $supplier['settings']['column_primary_price'];
    }

    if (!empty($supplier['settings']['column_price'])) {
        $prices[] = $supplier['settings']['column_price'];
    }

    $supplier['settings']['price_order'] = implode(',', $prices);

    $supplierModel->updateById($supplier['id'], ['settings' => serialize($supplier['settings'])]);
}
