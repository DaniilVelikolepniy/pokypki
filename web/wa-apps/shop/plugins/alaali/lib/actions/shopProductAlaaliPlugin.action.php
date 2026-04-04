<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

/**
 * Экшн в редактировании продукта - "Изображения харакетристик"
 */
class shopProductAlaaliPluginAction extends waViewAction {

    /**
     * постоянные типа вывода в бэкенде, также используются для фронтеэда в методе getFeaturesImg(_id,_code) (SELECTABLE_ONLY)
     */
    const SELECTABLE_ONLY = 2;
    const VIEW_BY_PRODUCT_TYPES = 1;
    const ALL_FEAUTRES = 0;

    /**
     * массив картинок характеристик конкретного продукта
     * @var array
     */
    protected static $product_img_list = array();

    public function execute() {

        $this->getResponse()->addHeader("Cache-Control", "no-store, no-cache, must-revalidate");
        $this->getResponse()->addHeader("Expires: " , date("r"));

        $plugin_url = wa()->getPlugin('alaali')->getPluginStaticUrl();
        $this->view->assign('plugin_url', $plugin_url);

        $this->setTemplate(wa('shop')->getAppPath().'/plugins/alaali/templates/actions/backend/features.html');
        $product_id = waRequest::request('id',0);

        //заглушка для нового товара
        if ( $product_id == 'new') {
            $this->view->assign('product_id',$product_id);
            return;
        }
        if (!$product_id) {
            new waException("Unknown product");
        }

        $setting_namespace = array('shop', 'alaali');
        $app_settings_model = new waAppSettingsModel();
        $ajax = $app_settings_model->get($setting_namespace, 'ajax', 0);
        $show = json_decode($app_settings_model->get($setting_namespace,'show'), true);

        $features_model = new shopFeatureModel();
        $features = $features_model->select("*")->where("selectable=1")->order('id')->fetchAll('id');
        if( !is_null($product_id)) {
            /*Для картинок на странице редактирования продукта показывает характеристики только для этого типа(у продукта всегда есть тип)*/
            $product = new shopProduct($product_id);
            $product_type_id = $product['data']['type_id'];
            $product_f_types = $features_model->getByType($product_type_id, null, false);
            $product_f_type = array();
            foreach ($product_f_types as $value){
                $product_f_type[$value['id']] = $value;
            }
            $features = array_intersect_key($features, $product_f_type);
        }

        $IMG_DIR = shopAlaaliHelper::getProductImgPath($product_id, false);
        $IMG_URL = shopAlaaliHelper::getProductImgPath($product_id, true);
        foreach ( $features as &$f ) {
            if ( !$ajax || ($ajax && !empty($show[$f['code']])) ){
                $values = $features_model->getFeatureValues($f);
                foreach ($values as $v_id => $v){
                    if ( !is_object($v) && !is_array($v)) {
                        $value = $v; //тут просто строка
                    } else {
                        $value = $v['value']; //тут цвет или размерность. в общем объект/массив
                    }
                    $f['values'][$v_id] = array(
                        'id' => $v_id,
                        'value' => htmlspecialchars($value)
                    );
                    $filename = $f['id']."_".$v_id."_".$f['type'];
                    foreach(glob($IMG_DIR."/".$filename.".*", GLOB_NOSORT) as $img) {
                        $f['values'][$v_id]['img'] = $IMG_URL."/".basename($img);
                    }
                }
                unset($value);
            }
        }
        unset($f);

        $this->view->assign('alaalipage', 'product');
        $this->view->assign('alaali_ajax',$ajax);
        $this->view->assign('show',$show);
        $this->view->assign('product_id',$product_id);
        $this->view->assign('features',$features);
    }
}
