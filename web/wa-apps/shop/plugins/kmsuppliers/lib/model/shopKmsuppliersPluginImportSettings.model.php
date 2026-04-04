<?php

/**
 * Class shopKmsuppliersPluginImportSettingsModel
 */
class shopKmsuppliersPluginImportSettingsModel extends waModel
{
    protected $table = 'shop_kmsuppliers_import_settings';

    const STOCKS_EQUAL      = 0;
    const STOCKS_DISTRIBUTE = 1;

    /**
     * @param $import_id
     *
     * @return array
     * @throws waException
     */
    public function getAllImportSettings($import_id)
    {
        if (!$import_id) {
            return [];
        }
        $settings = $this->getByField('import_id', $import_id, true);
        $res = [];
        foreach ($settings as $s) {
            $res[$s['name']] = $s['value'];
        }

        return $res;
    }

    /**
     * @param $profile_id
     *
     * @return array
     * @throws waException
     */
    public function getAllProfileSettings($profile_id)
    {
        if (!$profile_id) {
            return [];
        }
        $settings = $this->getByField('profile_id', $profile_id, true);
        $res = [];
        foreach ($settings as $s) {
            $res[$s['name']] = $s['value'];
        }

        return $res;
    }
}
