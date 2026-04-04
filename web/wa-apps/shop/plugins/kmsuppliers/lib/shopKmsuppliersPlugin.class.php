<?php

class shopKmsuppliersPlugin extends shopPlugin
{
    const ID = 'kmsuppliers';

    /**
     * @var shopKmsuppliersPluginSettings[]
     */
    protected static $import_settings = array();

    /**
     * @var shopKmsuppliersPlugin
     */
    protected static $instance;

    /**
     * @return shopKmsuppliersPlugin
     * @throws waException
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = wa('shop')->getPlugin(self::ID);
        }

        return self::$instance;
    }

    /**
     * @return shopKmsuppliersPluginSettings
     */
    public static function getImportSettings($import_id = 0)
    {
        if (!array_key_exists($import_id, self::$import_settings)) {
            self::$import_settings[$import_id] = new shopKmsuppliersPluginSettings($import_id);
        }

        return self::$import_settings[$import_id];
    }

    public static function printPerformanceLog($method)
    {
        if (waSystemConfig::isDebug()) {
            waLog::log($method . ': ' . memory_get_peak_usage(false) / 1024, 'kmsuppliers/_performance.log');
        }
    }
}
