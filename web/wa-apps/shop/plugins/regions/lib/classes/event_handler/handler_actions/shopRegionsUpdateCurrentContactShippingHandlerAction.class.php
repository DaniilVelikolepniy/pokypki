<?php

class shopRegionsUpdateCurrentContactShippingHandlerAction implements shopRegionsIHandlerAction
{
    public function execute($plugin_routes)
    {
        if (wa()->getEnv() != 'frontend' || waRequest::getMethod() == 'post') {
            return;
        }

        $settings = shopRegionsSettings::getInstance();

        if (!$settings->auto_select_city_enable) {
            return;
        }

        $regions_routing = shopRegionsRouting::getInstance();
        $current_city = $regions_routing->getCurrentCity();

        if ($current_city) {
            $shipping_address_patcher = shopRegionsAddressPatcher::getInstance();
            $shipping_address_patcher->patchAll($current_city);
        }
    }
}
