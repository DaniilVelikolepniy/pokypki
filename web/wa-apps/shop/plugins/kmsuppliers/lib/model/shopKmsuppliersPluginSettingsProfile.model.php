<?php

/**
 * Class shopKmsuppliersPluginSettingsProfileModel
 */
class shopKmsuppliersPluginSettingsProfileModel extends waModel
{
    protected $table = 'shop_kmsuppliers_settings_profile';

    /**
     * @var shopKmsuppliersPluginSettingsObject
     */
    protected $data;

    /**
     * @var shopKmsuppliersPluginSettingsProfile
     */
    protected $settings;

    public function __construct($type = null, $writable = false)
    {
        parent::__construct($type, $writable);

        $this->data = new shopKmsuppliersPluginSettingsObject([]);
    }

    /**
     * @return shopKmsuppliersPluginSettingsObject
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * @param shopKmsuppliersPluginSettingsObject $data
     */
    public function setData($data)
    {
        $this->data = $data;
    }

    /**
     * @return shopKmsuppliersPluginSettingsProfile
     */
    public function getSettings()
    {
        return $this->settings;
    }

    /**
     * @param shopKmsuppliersPluginSettingsProfile $settings
     *
     * @return $this
     */
    public function setSettings(shopKmsuppliersPluginSettingsProfile $settings)
    {
        $this->settings = $settings;

        return $this;
    }

    public function delete($id = 0)
    {
        if (!$id) {
            $id = $this->getData()->id;
        }

        if (!$id) {
            return false;
        }

        $this
            ->setSettings(new shopKmsuppliersPluginSettingsProfile($id))
            ->getSettings()
                ->delete();

        $this->deleteById($id);
    }

    /**
     * @param int $id
     *
     * @return bool
     * @throws waException
     */
    public function copy($id = 0)
    {
        if (!$id) {
            $id = $this->getData()->id;
        }

        if (!$id) {
            return false;
        }



        $this
            ->setSettings(new shopKmsuppliersPluginSettingsProfile($id))
            ->getSettings()
                ->delete();

        $this->deleteById($id);
    }
}

