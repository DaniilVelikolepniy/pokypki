<?php
ini_set("display_errors",1);
error_reporting(E_ALL);

class shopKilldoublesPluginBackendDeleteController extends waJsonController {
    
    protected $plugin_id = array('shop', 'killdoubles');
    
    public function execute() {
        $app_settings_model = new waAppSettingsModel();
        $settings = $app_settings_model->get($this->plugin_id);
        if(!$settings['rule'])
            $settings['rule'] = 0;
        
        $model = new waModel();
        $sku_model = new shopProductSkusModel();
        $product_model = new shopProductModel();
        
        if($settings['rule'] == 4){
            $query = $model->query("SELECT * FROM shop_product_skus WHERE sku != '' GROUP BY sku HAVING COUNT(sku) > 1 ORDER BY product_id");
        }elseif($settings['rule'] == 5){
            $query = $model->query("SELECT p.*, s.sku FROM shop_product as p LEFT JOIN shop_product_skus as s ON p.id = s.product_id GROUP BY p.name  HAVING COUNT(p.id) > 1 ORDER BY p.name, s.sku DESC");
        }else{
            $query = $model->query("SELECT * FROM shop_product_skus as sku GROUP BY product_id HAVING COUNT(sku.product_id) > 1 ORDER BY product_id");
        }
        
        while( $true_product = $query->fetch() ){
            switch($settings['rule']){
                case 0:
                    $sku_for_del = $model->query("SELECT id FROM shop_product_skus WHERE product_id = '$true_product[product_id]' AND id != '$sku_p[id]'")->fetchAll();
                    foreach($sku_for_del as $key_s => $sku_s){//Skus
                        $sku_model->delete($sku_s['id']);
                    }
                break;
                
                case 1:
                    $sku_for_del = $model->query("SELECT id FROM shop_product_skus WHERE product_id = '$true_product[product_id]' GROUP BY name HAVING COUNT(id) > 1")->fetchAll();
                    foreach($sku_for_del as $key_s => $sku_s){//Skus
                        $sku_model->delete($sku_s['id']);
                    }
                break;
                case 2:
                    $sku_for_del = $model->query("SELECT id FROM shop_product_skus WHERE product_id = '$true_product[product_id]' GROUP BY sku HAVING COUNT(id) > 1")->fetchAll();
                    foreach($sku_for_del as $key_s => $sku_s){//Skus
                        $sku_model->delete($sku_s['id']);
                    }
                break;
                case 3:
                    $sku_for_del = $model->query("SELECT id FROM shop_product_skus WHERE product_id = '$true_product[product_id]' AND sku != '' GROUP BY sku HAVING COUNT(id) > 1")->fetchAll();
                    foreach($sku_for_del as $key_s => $sku_s){//Skus
                        $sku_model->delete($sku_s['id']);
                    }
                break;
                case 4:                    
                    $sku_for_del = $model->query("SELECT product_id FROM shop_product_skus WHERE sku = '$true_product[sku]' AND id != '$true_product[id]' AND product_id != $true_product[product_id] GROUP BY sku")->fetchAll();
                    foreach($sku_for_del as $key_s => $sku_s){//Skus
                        $product_model->delete(array($sku_s['product_id']));
                    }
                break;
                case 5:
                    $product_model->delete(array($true_product['id']));
                break;
            }
            
        }
        
        $this->response = array( 'message' => true );
        
    }
}