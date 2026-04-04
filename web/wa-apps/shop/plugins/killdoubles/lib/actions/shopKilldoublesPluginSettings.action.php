<?php

class shopKilldoublesPluginSettingsAction extends waViewAction {
    
    protected $plugin_id = array('shop', 'killdoubles');

    public function execute() {        
        $model = new waModel();
        
        $from = waRequest::request('from', 0);

        $app_settings_model = new waAppSettingsModel();
        $settings = $app_settings_model->get($this->plugin_id);
        
        $this->view->assign('settings', $settings);
        
        switch($settings['rule']){
            case "5":
                $doubles = $model->query("SELECT p1.*, s.name as sku_name, s.sku as sku_art, s.id as sku_id FROM shop_product as p1 LEFT JOIN shop_product_skus as s ON p1.id = s.product_id WHERE p1.name = (SELECT p2.name FROM shop_product as p2 WHERE p2.name = p1.name GROUP BY p2.name HAVING count(p2.id) > 1) ORDER BY p1.name, s.sku DESC LIMIT $from, 100")->fetchAll();
            break;
            default:
                $doubles = $model->query("SELECT *, sku.name AS name_sku, p.name AS name_product, sku.id AS sku_id FROM shop_product_skus as sku LEFT JOIN shop_product as p ON sku.product_id = p.id ORDER BY p.name limit $from, 100")->fetchAll();
            break;
        }
        
        
        if(($from-100)<100)  
            $from_minus = 0;
        else                
            $from_minus = $from-100;
        
        $this->view->assign('doubles', array( 'arr' => $doubles, 'from_cur' => $from, 'from_plus' => ($from+100), 'from_minus' => $from_minus));
    }
}