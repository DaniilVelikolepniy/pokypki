<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

/**
 * Экшн настроек плагина.
 * TODO: включение/выключение, настройки сжатия jpeg при заливке.
 * Возможно задание размеров изображений при созданении. Для различных характерисктик свои.
 */
class shopAlaaliPluginSettingsAction extends waViewAction {
    public function execute() {
        $setting_namespace = array('shop', 'alaali');
        $app_settings_model = new waAppSettingsModel();
        $ajax = $app_settings_model->get($setting_namespace, 'ajax', 0);
        $this->view->assign('ajax',$ajax);

        $resize = $app_settings_model->get($setting_namespace, 'resize', 0);
        $this->view->assign('resize',$resize);

        $size = $app_settings_model->get($setting_namespace, 'size', 0);
        $this->view->assign('size',$size);

        $quality = $app_settings_model->get($setting_namespace, 'quality', 0);
        $this->view->assign('quality',$quality);
    }
}
