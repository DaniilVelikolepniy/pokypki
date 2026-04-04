<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

class shopAlaaliPluginBackendAjaxVAluesController extends waJsonController {
    public function execute() {
        $fcode = waRequest::request('fcode');
        $product_id = waRequest::request('product_id');
        $service_id = waRequest::request('service_id');

        if ( empty($fcode) ) {
            $this->setError('Переданы неверные данные');
            return;
        }

        //получаем значения по коду характеристики
        if(!empty($product_id)){
            //для вызова со старницы продукта и получение индивидуальных картинок
            $result = $this->getProductFeatureValues($fcode, $product_id);
        } elseif (!empty($service_id)){
            //для вызова со старницы общих картинок услуг
            $result = $this->getServiceValues($service_id);
        } else {
            //для вызова со старницы общих картинок
            $result = $this->getFeatureValues($fcode);
        }

        if (!empty($result['values']) || !empty($result['variants'])){

            $view = new waSmarty3View( wa('shop'), array('compile_id' => 'alaali') );
            $this->response['result']=$result;
            if ( !empty($product_id) ){
                $view->assign('alaali_page', 'product');
                $view->assign('feature', $result);
            } elseif( !empty($service_id) ) {
                $view->assign('alaali_page', 'services');
                $view->assign('service', $result);
            } else {
                $view->assign('alaali_page', 'features');
                $view->assign('feature', $result);
            }

            $html = $view->fetch(wa()->getAppPath().'/plugins/alaali/templates/actions/backend/values.html');
            $this->response['html']=$html;
        }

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

    private function getServiceValues($service_id = null){
        $IMG_DIR = wa('shop')->getDataPath('features/services', true);
        $IMG_URL = wa()->getDataUrl('features/services', true, 'shop');
        $service_model = new shopServiceModel();
        $service_variant = new shopServiceVariantsModel();

        $service = $service_model->getById($service_id);
        $variants = $service_variant->get($service_id);
        foreach($variants as $key=>$variant){
            $service['variants'][$variant['id']] = $variant;
        }
        foreach($service['variants'] as $key=>$variant) {
            $filename = $service_id."_".$variant['id'];
            foreach(glob($IMG_DIR."/".$service_id."/".$filename.".*", GLOB_NOSORT) as $img) {
                $service['variants'][$key]['image'] = $IMG_URL."/".$service_id."/".basename($img);
                break;
            }
        }
        if ( !empty($variants) ) {
            return $service;
        }

        return array();
    }

    private function getProductFeatureValues($fcode = null, $product_id = null){
        $IMG_DIR = shopAlaaliHelper::getProductImgPath($product_id, false);
        $IMG_URL = shopAlaaliHelper::getProductImgPath($product_id, true);
        $model = new shopFeatureModel();
        $feature = $model->getByCode($fcode);
        $values = $model->getFeatureValues($feature);
        foreach ($values as $v_id => $v){
            if ( !is_object($v) && !is_array($v)) {
                $value = $v; //тут просто строка
            } else {
                $value = $v['value']; //тут цвет или размерность. в общем объект/массив
            }
            $feature['values'][$v_id] = array(
                'id' => $v_id,
                'value' => htmlspecialchars($value)
            );
            $filename = $feature['id']."_".$v_id."_".$feature['type'];
            foreach(glob($IMG_DIR."/".$filename.".*", GLOB_NOSORT) as $img) {
                $feature['values'][$v_id]['img'] = $IMG_URL."/".basename($img);
                break;
            }
        }

        if ( !empty($values) ) {
            return $feature;
        }

        return array();
    }

    private function getFeatureValues($fcode = null){
        $IMG_DIR = wa()->getDataPath('features', true, 'shop');
        $IMG_URL = wa()->getDataUrl('features', true, 'shop');
        $path = $IMG_URL."/images/";

        $model = new shopFeatureModel();
        $feature = $model->getByCode($fcode);
        $values = $model->getFeatureValues($feature);
        foreach ($values as $v_id => $v){
            if ( !is_object($v) && !is_array($v)) {
                $value = $v; //тут просто строка
            } else {
                $value = $v['value']; //тут цвет или размерность. в общем объект/массив
            }
            $feature['values'][$v_id] = array(
                'id' => $v_id,
                'value' => htmlspecialchars($value)
            );
            $filename = $feature['id']."_".$v_id."_".$feature['type'];
            foreach(glob($IMG_DIR."/images/".$filename.".*", GLOB_NOSORT) as $img) {
                $feature['values'][$v_id]['img'] = $IMG_URL."/images/".basename($img);
                break;
            }
        }

        if ( !empty($values) ) {
            return $feature;
        }

        return array();
    }
}
