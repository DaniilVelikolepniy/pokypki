<?php

class shopRegionsViewHelper extends waViewHelper
{
    public static function getPageContent()
    {
        return self::getContentPage();
    }

    public static function getContentPage()
    {
        $helper = new shopRegionsHelper();
        if (!$helper->isRegionsInstalled() || waRequest::param('action') != 'page') {
            /** @var array $page */
            $page = wa()->getView()->getVars('page');

            return $page['content'];
        }

        $context = new shopRegionsPluginContext();
        $optimizer_manager = new shopRegionsOptimizerManager($context);

        $optimizer = $optimizer_manager->getPageOptimizer();
        $optimizer->execute();

        /** @var array $page */
        $page = wa()->getView()->getVars('page');

        return $page['content'];
    }

    public static function getWindow()
    {
        return self::renderButton();
    }

    public static function getCurrentCity()
    {
        $routing = shopRegionsRouting::getInstance();

        $city = $routing->getCurrentCity();

        if (!$city) {
            return null;
        }

        return $city->toArray();
    }

    public static function isConfirmedLocation()
    {
        $session_storage = shopRegionsSessionStorage::getInstance();

        return $session_storage->isConfirmedLocation();
    }

    public static function getDetectedCity()
    {
        $routing = shopRegionsRouting::getInstance();

        $city = $routing->getDetectedCity();

        if (!$city) {
            return null;
        }

        return $city->toArray();
    }

    public static function getProposedCity()
    {
        $routing = shopRegionsRouting::getInstance();

        $city = $routing->getProposedCity();

        if (!$city) {
            return null;
        }

        return $city->toArray();
    }

    public static function renderButton()
    {
        $plugin_helper = shopRegionsPlugin::getHelper();

        if (!$plugin_helper->isInstalledAndEnabled()) {
            return '';
        }

        return $plugin_helper->renderThemeTemplate('shop', 'plugin.regions.button.html');
    }

    public static function frontendHead()
    {
        $plugin_helper = shopRegionsPlugin::getHelper();

        if (!$plugin_helper->isInstalledAndEnabled()) {
            return '';
        }

        if (waRequest::get('shop_plugins_regions')) {
            self::handleRequest();
        }

        return $plugin_helper->renderTemplate('FrontendHead.html', [
            'plugin_version' => $plugin_helper->getVersion()
        ]);
    }

    private static function handleRequest()
    {
        $routing = shopRegionsRouting::getInstance();
        $raw_data = waRequest::get('shop_plugins_regions');

        if (isset($raw_data['env_key'])) {
            $routing->restoreEnv($raw_data['env_key']);
            return;
        }

        if (isset($raw_data['confirm'])) {
            $session_storage = shopRegionsSessionStorage::getInstance();
            $session_storage->setConfirmedLocation(true);
            return;
        }

        $location_service = shopRegionsLocationService::getInstance();
        $city = null;

        if (isset($raw_data['city_id'])) {
            $city = shopRegionsCity::load($raw_data['city_id']);
        } elseif (isset($raw_data['fias_id'])) {
            $location = $location_service->getByFiasId($raw_data['fias_id']);

            if ($location) {
                $city = $routing->getCityByLocation($location);
            }
        } elseif (isset($raw_data['proposed'])) {
            $city = $routing->getProposedCity();
        }

        if ($city) {
            $routing->changeCity($city);
        } else {
            $routing->cleanParams();
        }
    }

    public static function renderWindow()
    {
        $plugin_helper = shopRegionsPlugin::getHelper();

        if (!$plugin_helper->isInstalledAndEnabled()) {
            return '';
        }

        return $plugin_helper->renderThemeTemplate('shop', 'plugin.regions.window.html');
    }

    public static function getSettings()
    {
        return shopRegionsSettings::getInstance()->toArray();
    }

    public static function getDadataLocations()
    {
        return shopRegionsDadataGetLocations::getInstance()->getLocations();
    }

    public static function getCities($custom_sort = false)
    {
        $collection = new shopRegionsCityCollection();

        $routing = shopRegionsRouting::getInstance();
        $storefront_service = shopRegionsStorefrontService::getInstance();
        $collection
            ->enabledOnly()
            ->leftJoinRegion()
            ->orderBy($custom_sort ? 'sort' : 'name');

        $settings = shopRegionsSettings::getInstance();

        if ($settings->group_by_domain) {
            $domain = $storefront_service->getCurrentDomain();
            $storefronts = $storefront_service->getClusterStorefronts($domain);
            $collection->withStorefronts($storefronts);
        }

        return array_values($collection->getCities());
    }

    public static function filterPopular($cities)
    {
        $result = [];

        foreach ($cities as $city) {
            if ($city['is_popular'] === '1') {
                $result[] = $city;
            }
        }

        return $result;
    }

    public static function groupByColumns($cities, $count_columns)
    {
        $result = [];
        $offset = 0;

        for ($i = 0; $i < $count_columns; $i++) {
            $count_per_column = ceil((count($cities) - $offset) / ($count_columns - $i));
            $result[$i] = array_slice($cities, $offset, $count_per_column);
            $offset += $count_per_column;
        }

        return $result;
    }

    public static function groupByCountryAndRegion($cities)
    {
        $country_model = new waCountryModel();
        $region_model = new waRegionModel();
        $cities_by_country = [];

        foreach ($cities as $city) {
            if (!isset($cities_by_country[$city['country_iso3']])) {
                $cities_by_country[$city['country_iso3']] = [
                    'data' => $country_model->get($city['country_iso3']),
                    'regions' => []
                ];
            }

            if (!isset($cities_by_country[$city['country_iso3']]['regions'][$city['region_code']])) {
                $cities_by_country[$city['country_iso3']]['regions'][$city['region_code']] = [
                    'data' => $region_model->get($city['country_iso3'], $city['region_code']),
                    'cities' => []
                ];
            }

            $cities_by_country[$city['country_iso3']]['regions'][$city['region_code']]['cities'][] = $city;
        }

        return $cities_by_country;
    }

    public static function parseTemplate($template)
    {
        $helper = new shopRegionsHelper();
        if (!$helper->isRegionsInstalled()) {
            return $template;
        }

        $context = new shopRegionsPluginContext();
        $view = $context->getTemplateView();

        return $view->fetch($template);
    }
}
