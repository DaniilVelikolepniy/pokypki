<?php

class shopKilldoublesPluginBackendSaveController extends waJsonController {
    
    protected $plugin_id = array('shop', 'killdoubles');

    public function execute() {
        $app_settings_model = new waAppSettingsModel();
        $shop_up = waRequest::post('shop_killdoubles', array());
        foreach ($shop_up as $name => $val) {
            $app_settings_model->set($this->plugin_id, $name, $val);
        }
    }
}
