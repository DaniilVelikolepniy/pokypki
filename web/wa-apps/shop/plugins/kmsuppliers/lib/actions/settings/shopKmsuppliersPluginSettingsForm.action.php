<?php

/**
 * Class shopKmsuppliersPluginSettingsFormAction
 */
class shopKmsuppliersPluginSettingsFormAction extends shopKmsuppliersPluginBaseViewAction
{
    protected $modelClass = 'shopKmsuppliersPluginSettingsProfileModel';

    /**
     * @throws waException
     */
    public function execute()
    {
        $id = waRequest::get('id');

        if (!$id) {
            $kmsettings = new shopKmsuppliersPluginSettings();
        } else {
            /** @var shopKmsuppliersPluginSettingsProfileModel $profile */
            $profile = $this->findOr404($id);
            $kmsettings = new shopKmsuppliersPluginSettingsProfile($profile->getData()->id);
        }

        $this->view->assign(
            [
                'external'    => 1,
                'kmsettings'  => $kmsettings,
            ]
        );
    }
}
