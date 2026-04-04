<?php

/**
 * Class shopKmsuppliersPluginSettingsProfileCopyController
 */
class shopKmsuppliersPluginSettingsProfileCopyController extends shopKmsuppliersPluginBaseJsonController
{
    protected $modelClass = 'shopKmsuppliersPluginSettingsProfileModel';

    /**
     * @throws waException
     */
    public function execute()
    {
        if (waRequest::method() != 'post') {
            $this->setError('wrong method');

            return;
        }

        $profileId = waRequest::post('id', waRequest::TYPE_INT, 0);

        if (empty($profileId)) {
            $this->setError('empty data');

            return;
        }

        /** @var shopKmsuppliersPluginSettingsProfileModel $oldProfile */
        $oldProfile = $this->findOr404($profileId);
        $oldProfile->setSettings(new shopKmsuppliersPluginSettingsProfile($profileId));

        $profile = new shopKmsuppliersPluginSettingsProfileModel();
        $profile->setSettings($oldProfile->getSettings());
        $profile->getSettings()->setNew(true);

        $profileData = $oldProfile->getData()->getData();

        unset($profileData['id'], $profileData['updated_at']);
        $profileData['name'] = 'Копия '.$profileData['name'];
        $profileData['created_at'] = date('Y-m-d H:i:s');
        $profileData['created_by'] = wa()->getUser()->getId();

        $profileId = $profile->insert($profileData);
        if ($profileId) {
            $profile->getSettings()->setSettingsId($profileId)->saveProfile();
        } else {
            $this->setError('insert error');

            return;
        }

        $this->response = $profileId;
    }
}
