<?php
$model = new waModel();
try {
    $model->query("SELECT dirpic FROM shop_category WHERE 0");
    $model->exec("ALTER TABLE shop_category DROP dirpic");
} catch (waDbException $e) {
    waLog::log('[Dirpic]: uninstall failed. Message: ' . $e->getMessage());
}