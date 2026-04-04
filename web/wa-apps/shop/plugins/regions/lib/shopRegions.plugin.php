<?php

class shopRegionsPlugin extends shopPlugin
{
    const EDIT_RIGHT_NAME = 'regions.edit_region';

    private static $helper;

    public static function getHelper()
    {
        if (!isset(self::$helper)) {
            self::$helper = new shopRegionsWaPluginHelper(
                shopRegionsWaHelper::getInstance(),
                'shop',
                'regions'
            );
        }

        return self::$helper;
    }

    public function seoFetchTemplatesHandler($view_vars)
    {
        $handler = new shopRegionsFetchTemplateEventHandler($view_vars);

        return $handler->handle();
    }

    public function seoFetchTemplateHelperHandler()
    {
        return shopRegionsPluginVariablesMeta::getMeta();
    }

    public function frontendHeadHandler()
    {
        $handler = new shopRegionsFrontendHeadEventHandler();

        return $handler->handle();
    }

    public function cartAddHandler()
    {
    }

    public function backendProductsHandler($params)
    {
        $handler = new shopRegionsBackendProductsEventHandler($params);

        return $handler->handle();
    }

    public function backendMenuHandler()
    {
        $handler = new shopRegionsBackendMenuEventHandler();

        return $handler->handle();
    }

    public function rightsConfigHandler(waRightConfig $config)
    {
        $config->addItem('regions_header', 'SEO-регионы', 'header', array('cssclass' => 'c-access-subcontrol-header', 'tag' => 'div'));
        $config->addItem(shopRegionsPlugin::EDIT_RIGHT_NAME, 'Редактирование регионов', 'checkbox', array('cssclass' => 'c-access-subcontrol-item'));
    }

    public function sitemapHandler($route)
    {
        $handler = new shopRegionsSitemapEventHandler($route);

        return $handler->handle();
    }

    public function routing($route = array())
    {
        if (wa()->getEnv() !== 'frontend') {
            return array();
        }

        $plugin_routes = parent::routing($route);

        $current_page_is_sitemap = preg_match('/^sitemap.*\.xml$/', wa()->getRouting()->getCurrentUrl());

        $current_city = null;

        if (!$current_page_is_sitemap) {
            $regions_routing = shopRegionsRouting::getInstance();
            $current_city = $regions_routing->getCurrentCity();
        }

        if ($current_page_is_sitemap || !$current_city || !$current_city->getID()) {
            return $plugin_routes;
        }

        $handler = new shopRegionsRoutingEventHandler($plugin_routes);

        return $handler->handle();
    }

    public function handleAppSitemapStructure()
    {
        return array(
            'is_shown' => false,
        );
    }

    public function backendExtendedMenu(&$params)
    {
        if (!self::userHasRightsToEditRegions()) {
            return;
        }

        $wa_app_url = wa('shop')->getAppUrl(null, true);
        $img_url = $this->getPluginStaticUrl(true) . 'img/regions.png';
        $params['menu']['regions_item'] = [
            "name" => 'SEO-регионы',
            "icon" => '<i class="icon16" style="background-image: url(' . $img_url . '); background-repeat: no-repeat"></i>',
            "url" => "{$wa_app_url}?plugin=regions",
        ];
    }

    public static function userHasRightsToEditRegions($user = null)
    {
        if ($user === null) {
            $user = wa()->getUser();
        }

        return $user->getRights('shop', shopRegionsPlugin::EDIT_RIGHT_NAME) != 0;
    }

    public function blogBackendAssets()
    {
        $settings = shopRegionsSettings::getInstance();

        if (!$settings->hide_blog_post_routes) {
            return null;
        }

        return wa()->getView()->fetch($this->path . '/templates/BlogBackendAssets.html');
    }
}
