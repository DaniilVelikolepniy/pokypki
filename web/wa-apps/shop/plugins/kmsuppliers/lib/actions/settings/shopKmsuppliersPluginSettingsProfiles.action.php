<?php

/**
 * Class shopKmsuppliersPluginSettingsProfilesAction
 */
class shopKmsuppliersPluginSettingsProfilesAction extends shopKmsuppliersPluginBaseViewAction
{
    public function execute()
    {
        $profiles = (new shopKmsuppliersPluginSettingsProfileModel())->select('*')->order('id desc')->fetchAll();

        $this->view->assign(compact('profiles'));
    }
}
