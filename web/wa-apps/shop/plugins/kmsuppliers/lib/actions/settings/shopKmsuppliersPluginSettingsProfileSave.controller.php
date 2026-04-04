<?php

/**
 * Class shopKmsuppliersPluginSettingsProfileAction
 */
class shopKmsuppliersPluginSettingsProfileSaveController extends shopKmsuppliersPluginBaseJsonController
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

        $profileData = waRequest::post('profile', waRequest::TYPE_ARRAY, []);

        if (empty($profileData)) {
            $this->setError('empty data');

            return;
        }

        $profileData['updated_at'] = date('Y-m-d H:i:s');

        /** @var shopKmsuppliersPluginSettingsProfileModel $profile */
        if (empty($profileData['id'])) {
            $profile = new shopKmsuppliersPluginSettingsProfileModel();
            $profile->setSettings(new shopKmsuppliersPluginSettingsProfile());

            $profileData['created_at'] = date('Y-m-d H:i:s');
            $profileData['created_by'] = wa()->getUser()->getId();

            $profileId = $profile->insert($profileData);
            if ($profileId) {
                $profile->getSettings()->setSettingsId($profileId)->saveProfile();
            } else {
                $this->setError('insert error');

                return;
            }
        } else {
            $profileId = $profileData['id'];
        }

        $profile = $this->findOr404($profileId);
        $profile->setSettings(new shopKmsuppliersPluginSettingsProfile($profileId));
        $settingsNewData = waRequest::post('shop_kmsuppliers', waRequest::TYPE_ARRAY, []);
        if (empty($settingsNewData)) {
            $this->setError('no new data');

            return;
        }

        unset($profileData['id']);

        $profile->getSettings()->updateData($settingsNewData);
        if ($profile->updateById($profileId, $profileData)) {
            $profile->getSettings()->saveProfile();
        } else {
            $this->setError('update error');

            return;
        }

        $this->response = $profileId;
    }
}
