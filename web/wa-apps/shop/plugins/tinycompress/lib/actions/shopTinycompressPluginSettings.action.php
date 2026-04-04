<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPluginSettingsAction extends waViewAction
{

    public function execute()
    {
        $settings = shopTinycompressHelper::getSettings();

        $this->view->assign('settings', $settings);
        $this->view->assign('plugin_url', wa()->getPlugin('tinycompress')->getPluginStaticUrl());
    }

}
