<?php
$app_settings_model = new waAppSettingsModel();
$shop_suppliers = array(
    'price_change'          => 0,
    'purchase_price_change' => 0,
    'markup_sort'           => json_encode(array('category', 'set', 'brand')),
    'min_markup_rub'        => 500,
    'min_markup_percent'    => 30.2,
    'stock_id'              => 0,
    'stock_ids'             => json_encode(array(0 => 0)),
);
foreach ($shop_suppliers as $key => $value) {
    $app_settings_model->set(array('shop', 'kmsuppliers'), $key, $value);
}
