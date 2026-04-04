<?php
$key = array('shop', 'articleupdater');
$app_settings_model = new waAppSettingsModel();

	$settings = array(
		'auto' => 0
	);
		foreach($settings as $k => $val)
			$app_settings_model->set($key, $k, $val);