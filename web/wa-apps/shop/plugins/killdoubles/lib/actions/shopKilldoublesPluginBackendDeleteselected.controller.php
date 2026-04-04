<?php
ini_set("display_errors",1);
error_reporting(E_ALL);

class shopKilldoublesPluginBackendDeleteselectedController extends waJsonController {
    
    protected $plugin_id = array('shop', 'killdoubles');
    
    public function execute() {
        $sku_model = new shopProductSkusModel();
        $product_model = new shopProductModel();
                
        $app_settings_model = new waAppSettingsModel();
        $settings = $app_settings_model->get($this->plugin_id);
        
        $sku_ids = waRequest::post('products', array());
        
        if(!empty($sku_ids)){
            foreach($sku_ids as $id){
                switch (@$settings['rule']) {
                    case "5":
                        $product_model->delete(array($id));
                    break;
                    default:
                        $sku_model->delete($id);
                    break;
                }
            }
        }

        $this->response = array( 'message' => true );
        
    }
}