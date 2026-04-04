<?php

/*
 * todo поправить блокировку
 * не блокируется то что надо
 * в частности, не блокируется на странице сеофильтра
 */
class shopSeofilterPlugin extends shopPlugin
{
    protected static $env;

    public static function getEnv()
    {
        if (!isset(self::$env)) {
            self::$env = new shopSeofilterWaEnv();
        }

        return self::$env;
    }

    public function handleRightsConfig(waRightConfig $config)
    {
        $handler = new shopSeofilterRightsConfigHandler($config);

        $handler->run();
    }

    public function routing($route = null)
    {
        $handler = new shopSeofilterRoutingHandler($route);

        return $handler->run();
    }

    public function handleFrontendCategory()
    {
        $handler = new shopSeofilterFrontendCategoryHandler();

        return $handler->run();
    }

    public function handleFrontendHead()
    {
        $handler = new shopSeofilterFrontendHeadHandler();

        return $handler->run();
    }

    public function handleSeoAssignCase($case_type)
    {
        $handler = new shopSeofilterSeoAssignCaseHandler($case_type);

        return $handler->run();
    }

    public function handleBackendMenu()
    {
        $handler = new shopSeofilterBackendMenuHandler();

        return $handler->run();
    }

    public function handleSitemap($route)
    {
        $handler = new shopSeofilterSitemapHandler($route);

        return $handler->run();
    }

    public function handleAppSitemapIndexSitemap($route)
    {
        $handler = new shopSeofilterAppSitemapIndexSitemapHandler($route);

        return $handler->run();
    }

    public function handleAppSitemapStructure()
    {
        $handler = new shopSeofilterAppSitemapStructureHandler();

        return $handler->run();
    }

    public function backendExtendedMenu($params)
    {
        $wa_app_url = wa('shop')->getAppUrl(null, true);
        $img_url = $this->getPluginStaticUrl(true) . 'img/seofilter.png';
        $params['menu']['seofilter_item'] = [
            "name" => 'SEO-фильтр',
            "icon" => '<i class="icon16" style="background-image: url(' . $img_url . '); background-repeat: no-repeat"></i>',
            "url" => "{$wa_app_url}?plugin=seofilter",
        ];
    }
}
