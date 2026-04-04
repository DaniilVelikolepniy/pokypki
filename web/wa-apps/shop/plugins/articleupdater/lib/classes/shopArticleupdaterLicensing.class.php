<?php

/**
 *Сopyright "WA-Master ©"
 *Plugin for framework "Webasyst Shop Script"
 *The author of the plugin 'Snooper'- "snooper@ylig.ru"
 *The author site - "http://wa-master.ru"
 */
class shopArticleupdaterLicensing extends waLicensing
{
    protected static $static_slug = 'shop/plugins/articleupdater';

    public static function checkIsPremium()
    {
        return self::check()->isPremium();
    }
}