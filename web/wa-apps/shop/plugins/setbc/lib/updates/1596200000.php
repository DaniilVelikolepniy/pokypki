<?php
$model = new waModel();
$query = 'select * from shop_setbc_operation_options where name="under"';
foreach ($model->query($query)->fetchAll() as $row) {
    $options = json_encode([[
        'operator' => '-',
        'price_type' => $row['value']
    ]]);
    $model->query('UPDATE shop_setbc_operation_options SET value=?, name="operations" WHERE id=?', $options, $row['id']);
}

// UPDATE `shop_setbc_operation_options` SET `value` = 'adv_params4' WHERE `shop_setbc_operation_options`.`id` = 1489