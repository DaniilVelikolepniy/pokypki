<?php

// update detailed log option because of changed logic
$app_settings_model = new waAppSettingsModel();
$app_settings_model->set(array('shop', 'kmsuppliers'), 'log', '');