<?php
$model = new waModel();
try {
    $model->query("SELECT dirpic FROM shop_category WHERE 0");
} catch (waDbException $e) {
    $model->exec("ALTER TABLE shop_category ADD dirpic VARCHAR(255) NOT NULL DEFAULT '' AFTER name");
}
