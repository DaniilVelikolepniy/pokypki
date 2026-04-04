<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */
/**
 * основной экшн вывода в "настройках" бэкэнда магазина(характеристики)
 */
class shopAlaaliPluginBackendFeaturesAction extends waViewAction{

    const IMG_DIR = null;

    public function execute() {
        $this->setTemplate('plugins/alaali/templates/actions/backend/features.html');
        if (is_null(self::IMG_DIR)) {
            $this->IMG_DIR = wa('shop')->getDataPath('features', true);
        }

        $plugin_url = wa()->getPlugin('alaali')->getPluginStaticUrl();
        $this->view->assign('plugin_url', $plugin_url);

        $setting_namespace = array('shop', 'alaali');
        $app_settings_model = new waAppSettingsModel();
        $ajax = $app_settings_model->get($setting_namespace, 'ajax', 0);
        $this->view->assign('alaali_ajax',$ajax);

        $show = json_decode($app_settings_model->get($setting_namespace,'show'), true);
        $this->view->assign('show',$show);

        if ($ajax){
            $features_model = new shopFeatureModel();
            $features = $features_model->select("*")->where("selectable=1")->order('id')->fetchAll('id');
            $IMG_DIR = wa()->getDataPath('features/images/', true, 'shop');
            $IMG_URL = wa()->getDataUrl('features/images/', true, 'shop');
            foreach ( $features as &$f ) {
                if ( !empty($show[$f['code']]) ){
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
                        foreach(glob($IMG_DIR.$filename.".*", GLOB_NOSORT) as $img) {
                            $f['values'][$v_id]['img'] = $IMG_URL.basename($img);
                        }
                    }
                    unset($value);
                }
            }
        } else {
            $features = shopAlaaliHelper::getFeatures();
        }
        $this->view->assign('alaalipage','main');
        $this->view->assign('features',$features);
    }
}
