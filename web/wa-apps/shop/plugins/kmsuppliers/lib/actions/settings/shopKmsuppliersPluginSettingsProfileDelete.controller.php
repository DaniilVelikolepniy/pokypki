<?php

/**
 * Class shopKmsuppliersPluginSettingsProfileAction
 */
class shopKmsuppliersPluginSettingsProfileDeleteController extends shopKmsuppliersPluginBaseJsonController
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

        /** @var shopKmsuppliersPluginSettingsProfileModel $profile */
        $profile = $this->findOr404($profileId);

        $profile->delete();
    }
}
