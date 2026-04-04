<?php

$model = new waAppSettingsModel();
$model->set('contactme', 'agreement', 0);
$model->set('contactme', 'agreement_link', '');
$model->set('contactme', 'agreement_text', _w('I consent to the processing of personal data'));
