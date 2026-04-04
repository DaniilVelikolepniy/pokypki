<?php

$model = new waAppSettingsModel();
$model->set('contactme', 'txt_show', 1);
$model->set('contactme', 'txt_req', 1);
$model->set('contactme', 'req_warning', _w('Please fill all required fields.'));