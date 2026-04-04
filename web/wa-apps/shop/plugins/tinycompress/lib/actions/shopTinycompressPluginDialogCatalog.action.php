<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPluginDialogCatalogAction extends waViewAction
{

    public function execute()
    {
        $this->view->assign('plugin_url', wa()->getPlugin('tinycompress')->getPluginStaticUrl());
    }

}
