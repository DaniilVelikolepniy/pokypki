<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */
class shopAlaaliPluginBackendChangeviewtriggerController extends waJsonController {
    public function execute() {
        $fcode = waRequest::request('fcode');
        $viewtrigger = waRequest::request('viewtrigger');
        $product_id = waRequest::request('product_id');
        $service_id = waRequest::request('service_id');
        
        if ( empty($fcode) || is_null($viewtrigger) ) {
            $this->setError('Переданы неверные данные');
            return;
        }

        $app_settings_model = new waAppSettingsModel();
        $show = json_decode($app_settings_model->get(array('shop','alaali'),'show'), true);
        if ($viewtrigger){
            $show[$fcode] = $viewtrigger;
        } else {
            unset($show[$fcode]);
        }
        $app_settings_model->set(array('shop','alaali'),'show',json_encode($show));

        if (!waRequest::isXMLHttpRequest()) {
            if( !empty($product_id) ){
                $this->redirect(waRequest::server('HTTP_REFERER')."?action=products#/product/$product_id/edit/alaali/");
            } elseif( !empty($service_id) ) {
                $this->redirect(waRequest::server('HTTP_REFERER')."#/alaaliservices/");
            } else {
                $this->redirect(waRequest::server('HTTP_REFERER')."#/alaalifeatures/");
            }
        }
    }
}
