<?php

$params = array(
    'param' => array(
        'adv_params' => 'advParams',
        'price_set' => 'price'
    ),
    'act' => array(
        'clear_value' => 'clearValue',
        'del_param' => 'delParam',
        'set_base' => 'setBase',
        'set_price_value' => 'setPriceValue'
    ),
    'property' => array(
        'base_cat' => 'category_base',
        'compare_price' => 'price_compare',
        'purchase_price' => 'price_purchase',
        'diff_prices' => 'price_diff',
        'text_fields' => 'textFields',
        'create_datetime' => 'datetime_create',
        'edit_datetime' => 'datetime_edit',
        'image_id' => 'image',
        'video_url' => 'videoUrl',
        'adv_params' => 'advParams',
        'total_sales' => 'sales',
        'sku_sku' => 'sku',
    ),
);

$model = new waModel();
$query = 'UPDATE shop_setbc_operation_options SET value="%s" WHERE name="%s" AND value="%s"';
foreach ($params as $name_value => $values) {
    foreach ($values as $old => $new) {
        try {
            $model->query(sprintf($query, $new, $name_value, $old));
        } catch (Exception $e) {
        }
    }
}