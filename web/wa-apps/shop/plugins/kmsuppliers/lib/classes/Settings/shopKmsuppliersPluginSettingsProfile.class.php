<?php

/**
 * Class shopKmsuppliersPluginSettingsProfile
 */
class shopKmsuppliersPluginSettingsProfile extends shopKmsuppliersPluginSettings
{
    /**
     * @var bool
     */
    private $_new = true;

    private $_broken = false;

    public function __construct($import_id = 0)
    {
        parent::__construct($import_id);

        $this->_new = empty($import_id);
    }

    /**
     * @return bool
     */
    public function isNew()
    {
        return $this->_new;
    }

    /**
     * @param bool $new
     *
     * @return shopKmsuppliersPluginSettingsProfile
     */
    public function setNew($new)
    {
        $this->_new = $new;

        return $this;
    }

    /**
     * @return bool|resource
     */
    public function saveProfile()
    {
        $settings_to_save = $this->prepareData();

        if ($this->_new) {
            foreach ($settings_to_save as $i => $datum) {
                $settings_to_save[$i]['profile_id'] = $this->settingsId;
                $settings_to_save[$i]['import_id'] = null;
            }

            return $this->getImportSettingsModel()->multipleInsert($settings_to_save);
        }

        foreach ($settings_to_save as $i => $datum) {
            $name = $datum['name'];
            unset($datum['profile_id'], $datum['name']);

            $this->getImportSettingsModel()->updateByField(
                [
                    'profile_id' => $this->settingsId,
                    'name'       => $name,
                ],
                $datum
            );
        }
    }

    public function delete()
    {
        if ($this->settingsId) {
            $this->getImportSettingsModel()->deleteByField(['profile_id' => $this->settingsId]);
        }
    }

    /**
     * @return bool
     */
    public function isBroken()
    {
        return $this->_broken;
    }

    /**
     * @param int $import_id
     */
    public function loadSettings($profile_id)
    {
        if ($profile_id) {
            $this->settingsId = $profile_id;
            $this->loadByImportId($this->settingsId);
        }
    }

    private function loadByImportId()
    {
        // перезапишем настройками конкретного импорта
        $settings = $this->getImportSettingsModel()->getByField(
            [
                'profile_id' => $this->settingsId,
            ],
            true
        );

        $this->_broken = empty($settings);

        foreach ($settings as $setting) {
            $this->storage[$setting['name']] = $this->jsonDecode($setting['value']);
        }
    }
}
