<?php

/**
 * Class shopSeofilterDefaultTemplateSettings
 * @property bool $pagination_is_enabled
 * @property bool $ignore_personal_headers
 * @property bool $ignore_personal_description
 */
class shopSeofilterDefaultTemplateSettings extends shopSeofilterSettings
{
    protected function defaultSettings()
    {
        return array(
            'pagination_is_enabled' => self::DB_FALSE,
            'ignore_personal_headers' => self::DB_FALSE,
            'ignore_personal_description' => self::DB_FALSE,
        );
    }

    protected function booleanSettingsFields()
    {
        return array(
            'pagination_is_enabled' => 1,
            'ignore_personal_headers' => 1,
            'ignore_personal_description' => 1,
        );
    }
}
