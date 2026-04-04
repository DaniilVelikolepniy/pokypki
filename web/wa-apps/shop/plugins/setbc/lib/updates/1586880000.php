<?php
$model = new waModel();
try {
    $model->query('SELECT merge FROM shop_setbc_rule WHERE 1');
} catch (Exception $e) {
    $query = 'ALTER TABLE shop_setbc_rule ADD merge VARCHAR(3) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL AFTER exclude_set';
    $model->query($query);
    $model->query('update shop_setbc_rule set merge="AND" where 1');
}