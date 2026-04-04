<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

class shopAlaaliPlugin extends shopPlugin {

    /**
     * Отрисовывает доп.экш в редактировании продукта - "Изображения характеристик"
     * @param array $param параметры переданные хуком backendProduct
     * @return array
     */
    public function backendProduct($param) {

        $product_id = $param['data']['id'];
        if ($product_id && $product_id != 'new') {
            $edit_section_li = <<< EOD
                <li class='alaaliPlugin'>
                    <a href="?action=products#/product/$product_id/edit/alaaliPlugin/">Изображения характеристик</a>
                    <span class="shop-tooltip"><i class="icon10 info"></i><span>Загрузка индивидуальных картинок alaali для этого товара.<br></span></span>
                </li>
EOD;
            return ( array( 'edit_section_li' => $edit_section_li ));
        }
    }
    public function backendSettings(){
        $this->addJs('js/settings.js');
        $sidebar_middle = '<li><a href="?action=settings#/alaalifeatures/"><i class="icon16 ss camera-bw"></i>Изображения характеристик</a></li>';
        $sidebar_middle .='<li><a href="?action=settings#/alaaliservices/"><i class="icon16 ss camera-bw"></i>Изображения услуг</a></li>';
        return array('sidebar_middle_li'=>$sidebar_middle);
    }

    /**
     * Удаление изображений характеристик при удалении товара
     * @param array $param
     */
    public function productDelete($param) {
        foreach ($param['ids'] as $p_id) {
            $helper = new shopAlaaliHelper();
            $p_path = $helper->getProductImgPath($p_id);
            if( ! $helper->delProductFeaturesImages($p_path)) {
                throw new waException("Error while remove $p_path");
            }
        }
        return;
    }

    /**
     * Сохранение настроек
     * @param array $settings
     * @return array|void
     *
     */
    public function saveSettings($settings = array())
    {
        $ajax = waRequest::request('ajax', 0);
        $resize = waRequest::request('resize', 0);
        if ($resize){
            $size = waRequest::request('size', '100x0');
            $quality = waRequest::request('quality', 90);
        } else {
            $size = 0;
            $quality = 90;
        }

        $settings["ajax"] = $ajax;
        $settings["resize"] = $resize;
        $settings["size"] = $size;
        $settings["quality"] = $quality;
        parent::saveSettings($settings);
    }
}
