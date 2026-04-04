<?php


$model = new waModel();


try {
    $model->query('SELECT `referer_name` FROM `contactme_message` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_message` ADD `referer_name` varchar(255)";
    $model->exec($sql);
    
}

try {
    $model->query('SELECT `referer_url` FROM `contactme_message` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_message` ADD `referer_url` varchar(500)";
    $model->exec($sql);
    
}

