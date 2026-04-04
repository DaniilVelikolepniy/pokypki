<?php

class shopJivoPluginSettingsAction extends waViewAction
{
    public function execute()
    {
        $jivo = wa()->getPlugin('jivo');
        $this->view->assign('show_plugin', (int) $jivo->getSettings('show_plugin'));
        $this->view->assign('custom_widget_pos', (int) $jivo->getSettings('custom_widget_pos'));
        $this->view->assign('hide_in_mobile', (int) $jivo->getSettings('hide_in_mobile'));
        $this->view->assign('custom_widget_online_text', $jivo->getSettings('custom_widget_online_text'));
        $this->view->assign('custom_widget_offline_text', $jivo->getSettings('custom_widget_offline_text'));
        $this->view->assign('custom_widget_bg_color', $jivo->getSettings('custom_widget_bg_color'));
        $this->view->assign('custom_widget_font_color', $jivo->getSettings('custom_widget_font_color'));
        $this->view->assign('code', $jivo->getSettings('code'));
    }
}
