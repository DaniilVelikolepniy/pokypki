<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */
/**
 * основной экшн вывода в "настройках" бэкэнда магазина(услуги)
 */
class shopAlaaliPluginBackendServicesAction extends waViewAction{
    public function execute() {
        $this->setTemplate('plugins/alaali/templates/actions/backend/services.html');

        $plugin_url = wa()->getPlugin('alaali')->getPluginStaticUrl();
        $this->view->assign('plugin_url', $plugin_url);

        $setting_namespace = array('shop', 'alaali');
        $app_settings_model = new waAppSettingsModel();
        $ajax = $app_settings_model->get($setting_namespace, 'ajax', 0);
        $this->view->assign('alaali_ajax',$ajax);

        $show = json_decode($app_settings_model->get($setting_namespace,'show'), true);
        $this->view->assign('show',$show);

        if ($ajax){
            $IMG_DIR = wa('shop')->getDataPath('features/services', true);
            $IMG_URL = wa()->getDataUrl('features/services', true, 'shop');
            $service_model = new shopServiceModel();
            $service_variant = new shopServiceVariantsModel();
            $ss = $service_model->getAll();
            $services = array();
            foreach($ss as $service){
                $service_id = $service['id'];
                $services[$service_id] = $service;
                if ( !empty($show["serviceid_".$service['id']]) ){
                    $variants = $service_variant->get($service_id);
                    foreach($variants as $key=>$variant){
                        $services[$service_id]['variants'][$variant['id']] = $variant;
                    }
                    foreach($services[$service_id]['variants'] as $key=>$variant) {
                        $filename = $service_id."_".$variant['id'];
                        foreach(glob($IMG_DIR."/".$service_id."/".$filename.".*", GLOB_NOSORT) as $img) {
                            $services[$service_id]['variants'][$key]['image'] = $IMG_URL."/".$service_id."/".basename($img);
                            break;
                        }
                    }
                }
            }
        } else {
            $helper = new shopAlaaliHelper();
            $services = $helper->getServices();
        }

        $this->view->assign('alaalipage', 'service');
        $this->view->assign('services',$services);
    }
}
