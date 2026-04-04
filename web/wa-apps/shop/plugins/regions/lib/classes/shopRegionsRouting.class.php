<?php

class shopRegionsRouting
{
    private static $instance;
    private static $storefronts = null;
    private static $storefront_routes = null;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new shopRegionsRouting();
        }

        return self::$instance;
    }

    private $env_service;
    private $city_service;
    private $storefront_service;
    private $session_storage;
    private $settings;
    private $address_patcher;

    public function __construct(
        shopRegionsEnvService $env_service = null,
        shopRegionsCityService $city_service = null,
        shopRegionsStorefrontService $storefront_service = null,
        shopRegionsSessionStorage $session_storage = null,
        shopRegionsSettings $settings = null,
        shopRegionsAddressPatcher $address_patcher = null
    ) {
        // Обратная совместимость
        if ($env_service === null) {
            $env_service = shopRegionsEnvService::getInstance();
        }

        if ($city_service === null) {
            $city_service = shopRegionsCityService::getInstance();
        }

        if ($storefront_service === null) {
            $storefront_service = shopRegionsStorefrontService::getInstance();
        }

        if ($session_storage === null) {
            $session_storage = shopRegionsSessionStorage::getInstance();
        }

        if ($settings === null) {
            $settings = shopRegionsSettings::getInstance();
        }

        if ($address_patcher === null) {
            $address_patcher = shopRegionsAddressPatcher::getInstance();
        }

        $this->env_service = $env_service;
        $this->city_service = $city_service;
        $this->storefront_service = $storefront_service;
        $this->session_storage = $session_storage;
        $this->settings = $settings;
        $this->address_patcher = $address_patcher;
    }

    public function getCurrentCity()
    {
        $storefront = $this->storefront_service->getClosestStorefront();
        $location = $this->session_storage->getLocation($storefront);

        if ($location) {
            if (isset($location['location'])) {
                $city = $this->getCityByLocation($location['location']);

                if ($city) {
                    if (!$city->getID()) {
                        return $city;
                    }

                    if ($city->getStorefront() === $storefront) {
                        return $city;
                    }
                }
            }

            if (isset($location['city_id'])) {
                $city = shopRegionsCity::load($location['city_id']);

                if ($city && $city->getStorefront() === $storefront) {
                    return $city;
                }
            }
        }

        $city_collection = new shopRegionsCityCollection();
        $default_raw_city = $city_collection->getDefaultForStorefront($storefront);

        if ($default_raw_city) {
            return shopRegionsCity::build($default_raw_city);
        }

        return null;
    }

    public function getCityByLocation(shopRegionsLocation $location)
    {
        $city = $this->city_service->getExactCityByLocation($location);

        if ($city) {
            return $city;
        }

        if (!$this->settings->switch_to_unregistered_city_enabled) {
            return null;
        }

        $city = $this->city_service->getCityForMergeByLocation($location);

        if ($city) {
            return shopRegionsCity::mergeCityAndLocation($city, $location);
        }

        return shopRegionsCity::buildFromLocation($location);
    }

    public static function getAllStorefronts()
    {
        if (self::$storefronts === null) {
            self::$storefronts = self::getAllStorefrontsWithoutCache();
        }

        return self::$storefronts;
    }

    private static function getAllStorefrontsWithoutCache()
    {
        $routing = wa()->getRouting();
        $domains = $routing->getByApp('shop');

        $storefronts = array();

        foreach ($domains as $domain => $domain_routes) {
            foreach ($domain_routes as $route) {
                $storefront = $domain . '/' . ifset($route['url']);
                $storefronts[] = $storefront;
            }
        }

        return $storefronts;
    }

    public static function getStorefrontRoutes()
    {
        if (self::$storefront_routes === null) {
            self::$storefront_routes = self::getAllStorefrontRoutesWithoutCache();
        }

        return self::$storefront_routes;
    }

    private static function getAllStorefrontRoutesWithoutCache()
    {
        $routing = wa()->getRouting();
        $domains = $routing->getByApp('shop');

        $storefront_routes = array();

        foreach ($domains as $domain => $domain_routes) {
            foreach ($domain_routes as $route) {
                $storefront = $domain . '/' . ifset($route['url']);
                $storefront_routes[$storefront] = $route;
                $storefront_routes[$storefront]['domain'] = $domain;
            }
        }

        return $storefront_routes;
    }

    public function getCurrentStorefrontOld()
    {
        $route = $this->getCurrentRoute();

        return $route['domain'] . '/' . ifset($route['url']);
    }

    public function getCurrentRoute()
    {
        $routing = wa()->getRouting();
        $domain = $routing->getDomain();
        $route = $routing->getRoute();

        $route['domain'] = $domain;

        return $route;
    }

    public function getDetectedLocation()
    {
        if (!$this->settings->ip_analyzer_enable) {
            return null;
        }

        if ($this->session_storage->hasDetectedLocation()) {
            return $this->session_storage->getDetectedLocation();
        } else {
            $ip = waRequest::getIp();
            $ip_detector = shopRegionsIpDetector::getInstance();
            $detected_location = $ip_detector->getLocationByIp($ip);
            $this->session_storage->setDetectedLocation($detected_location);

            return $detected_location;
        }
    }

    public function getDetectedCity()
    {
        $detected_location = $this->getDetectedLocation();

        if (!$detected_location) {
            return null;
        }

        $city = $this->getCityByLocation($detected_location);

        if (!$city) {
            $city = $this->city_service->getClosestCityByLocation($detected_location);
        }

        return $city;
    }

    public function getProposedCity()
    {
        $currency_city = $this->getCurrentCity();

        if (!$currency_city) {
            return null;
        }

        $proposed_city = $this->getDetectedCity();

        if (!$proposed_city) {
            $proposed_city = $currency_city;
        }

        if ($proposed_city->toArray() == $currency_city->toArray() && !$this->settings->same_proposed_city_enable) {
            return null;
        }

        return $proposed_city;
    }

    public function changeCity(shopRegionsCity $city)
    {
        $storefront = $city->getStorefront();

        if (!$storefront) {
            $storefront = $this->storefront_service->getDefaultStorefront();
        }

        if (!$storefront) {
            $this->cleanParams();
            return;
        }

        if ($city->isVirtual()) {
            $this->session_storage->setLocation($storefront, [
                'location' => $city->getLocation()
            ]);
        } else {
            $this->session_storage->setLocation($storefront, [
                'city_id' => $city->getID()
            ]);
        }

        $this->session_storage->setConfirmedLocation(true);

        if ($this->settings->auto_select_city_enable) {
            $this->address_patcher->patchCheckoutContactAddress($city, true);
            $this->address_patcher->patchCheckoutOrderRegionAddress($city, true);
        }

        list($domain, $route) = $this->storefront_service->getDomainAndRoute($storefront);

        if (!$domain || !$route) {
            $this->cleanParams();
            return;
        }

        $current_url_params = waRequest::get();
        $params = waRequest::param();
        $target_url = null;

        if ($params['app'] === 'shop' && $params['module'] === 'frontend' && $params['action'] === 'category') {
            $target_url = $this->getTargetUrlForCategory($domain, $route, $params);
        }

        if (
            $params['app'] === 'shop' && $params['module'] === 'frontend'
            && in_array($params['action'], ['product', 'productReviews', 'productReviewsAdd', 'productPage'])
        ) {
            $target_url = $this->getTargetUrlForProduct($domain, $route, $params);
        }

        if ($target_url == null) {
            $current_route = wa()->getRouting()->getRoute();

            if ($params['app'] !== 'shop') {
                $routes = wa()->getRouting()->getByApp($params['app'], $domain);

                foreach ($routes as $_route) {
                    if ($current_route['url'] == $_route['url']) {
                        $route = $_route;
                        break;
                    }
                }

                foreach ($routes as $_route) {
                    $route = $_route;
                }
            }

            if ($current_route['app'] == $route['app']) {
                $current_route_prefix = waRouting::getUrlByRoute($current_route);
                $current_url_without_params = wa()->getConfig()->getRequestUrl(false, true);
                $current_url_without_params = substr(
                    $current_url_without_params,
                    strlen(wa()->getRootUrl()) - 1
                );
                $app_route_suffix = substr(
                    $current_url_without_params,
                    strlen($current_route_prefix) + 1
                );
                $target_url = waRouting::getUrlByRoute($route, $domain) . $app_route_suffix;
            } else {
                $target_url = waRouting::getUrlByRoute($route, $domain);
            }
        }

        $target_url_params = shopRegionsUrlUtil::getParams($target_url);
        $target_url_params = array_merge_recursive($current_url_params, $target_url_params);

        $key = $this->env_service->saveCurrentEnv();

        if ($key) {
            if (!isset($target_url_params['shop_plugins_regions']) || !is_array($target_url_params['shop_plugins_regions'])) {
                $target_url_params['shop_plugins_regions'] = [];
            }

            $target_url_params['shop_plugins_regions']['env_key'] = $key;
        }

        $target_url = shopRegionsUrlUtil::setParams($target_url, $target_url_params);
        $target_url = $this->cleanUrl($target_url);

        wa()->getResponse()->redirect($target_url);
    }

    private function getTargetUrlForCategory($domain, $route, $params)
    {
        $category_model = new shopCategoryModel();

        $category_id = ifset($params, 'category_id', null);

        if ($category_id) {
            $category = $category_model->getById($category_id);
        } else {
            $category = $category_model->getByField($params['url_type'] == 1 ? 'url' : 'full_url', $params['category_url']);
        }

        if (!$category) {
            return null;
        }

        return wa()->getRouteUrl(
            '/frontend/category',
            array('category_url' => $category[$route['url_type'] == 1 ? 'url' : 'full_url']),
            true,
            $domain,
            $route['url']
        );
    }

    private function getTargetUrlForProduct($domain, $route, $params)
    {
        $product_model = new shopProductModel();
        $product = $product_model->getByField('url', $params['product_url']);

        if (!$product) {
            return null;
        }

        $product = new shopProduct($product);

        $url_params = [
            'category_url' => $product->getCategoryUrl($route),
            'product_url' => $product->url
        ];

        if ($params['action'] == 'productPage') {
            $url_params['page_url'] = $params['page_url'];
        }

        return wa()->getRouteUrl(
            '/frontend/' . $params['action'],
            $url_params,
            true,
            $domain,
            $route['url']
        );
    }

    public function cleanParams()
    {
        $target_url = $this->cleanUrl(wa()->getConfig()->getRequestUrl(false));

        wa()->getResponse()->redirect($target_url);
    }

    private function cleanUrl($url)
    {
        $url_params = shopRegionsUrlUtil::getParams($url);

        foreach (['city_id', 'proposed', 'current', 'fias_id'] as $param_name) {
            if (isset($url_params['shop_plugins_regions'][$param_name])) {
                unset($url_params['shop_plugins_regions'][$param_name]);
            }
        }

        return shopRegionsUrlUtil::setParams($url, $url_params);
    }

    public function restoreEnv($key)
    {
        $this->env_service->restoreEnvByKey($key);
        $url = wa()->getConfig()->getRequestUrl(false);
        $params = shopRegionsUrlUtil::getParams($url);

        if (isset($params['shop_plugins_regions']['env_key'])) {
            unset($params['shop_plugins_regions']['env_key']);
        }

        $url = shopRegionsUrlUtil::setParams($url, $params);

        wa()->getResponse()->redirect($url);
    }
}
