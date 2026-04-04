<?php

/**
 * Class shopKmsuppliersPluginSettingsProfileAction
 */
class shopKmsuppliersPluginSettingsProfileAction extends shopKmsuppliersPluginBaseViewAction
{
    protected $modelClass = 'shopKmsuppliersPluginSettingsProfileModel';

    /**
     * @throws waException
     */
    public function execute()
    {
        $profileId = waRequest::get('id', waRequest::TYPE_INT, 0);

        /** @var shopKmsuppliersPluginSettingsProfileModel $profile */
        if (empty($profileId)) {
            $profile = new shopKmsuppliersPluginSettingsProfileModel();
            $profile->setSettings(new shopKmsuppliersPluginSettingsProfile());
        } else {
            $profile = $this->findOr404($profileId);
            $profile->setSettings(new shopKmsuppliersPluginSettingsProfile($profile->getData()->id));
        }

        $this->view->assign(compact('profile'));
    }
}
