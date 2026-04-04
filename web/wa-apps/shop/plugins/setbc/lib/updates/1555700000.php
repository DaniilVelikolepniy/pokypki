<?php
$model = new waModel();
$query = 'UPDATE shop_setbc_rule SET `status`=1 WHERE 1';
try {
    $model->query($query);
} catch (Exception $e) {
    waLog::log($e->getMessage());
}