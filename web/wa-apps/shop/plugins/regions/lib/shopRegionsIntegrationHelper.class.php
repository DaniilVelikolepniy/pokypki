<?php

class shopRegionsIntegrationHelper
{
    public static function getCurrentCity()
    {
        $helper = shopRegionsPlugin::getHelper();

        if (!$helper->isInstalledAndEnabled()) {
            return null;
        }

        $routing = shopRegionsRouting::getInstance();

        return $routing->getCurrentCity();
    }
}
