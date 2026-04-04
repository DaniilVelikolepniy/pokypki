<?php

$app_settings_model = new waAppSettingsModel();

$s = $app_settings_model->get(array('shop', 'kmsuppliers'), 'markup_sort');
$s2 = array_merge(json_decode($s, true), array('all'));

$app_settings_model->set(array('shop', 'kmsuppliers'), 'markup_sort', json_encode($s2));