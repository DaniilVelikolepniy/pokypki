<?php

class shopSeofilterLoggerFactory
{
    const CATALOG_CACHE_LOG = 'seofilter_catalog_cache';

    private static $catalog_cache_logger;
    private static $null_logger;

    /**
     * @return shopSeofilterLogger
     */
    public static function getCatalogCacheLogger()
    {
        $is_logging_enabled = shopSeofilterBasicSettingsModel::getSettings()->enable_cache_generator_logging;
        if (!$is_logging_enabled) {
            return self::getNullLogger();
        }

        if (!isset(self::$catalog_cache_logger)) {
            self::$catalog_cache_logger = new shopSeofilterWaLogger(self::CATALOG_CACHE_LOG);
        }

        return self::$catalog_cache_logger;
    }

    private static function getNullLogger()
    {
        if (!isset(self::$null_logger)) {
            self::$null_logger = new shopSeofilterNullLogger();
        }

        return self::$null_logger;
    }
}
