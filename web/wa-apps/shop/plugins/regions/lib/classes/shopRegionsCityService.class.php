<?php

class shopRegionsCityService
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self(
                shopRegionsStorefrontService::getInstance()
            );
        }

        return self::$instance;
    }

    private $storefront_service;

    public function __construct(shopRegionsStorefrontService $storefront_service)
    {
        $this->storefront_service = $storefront_service;
    }

    public function getExactCityByLocation(shopRegionsLocation $location)
    {
        $city_collection = new shopRegionsCityCollection();
        $city_collection
            ->enabledOnly()
            ->withName($location->getCity());

        $settings = shopRegionsSettings::getInstance();

        if ($settings->group_by_domain) {
            $domain = $this->storefront_service->getCurrentDomain();
            $storefronts = $this->storefront_service->getClusterStorefronts($domain);
            $city_collection->withStorefronts($storefronts);
        }

        $row = $city_collection->getFirst();

        if (!$row) {
            return null;
        }

        return shopRegionsCity::build($row);
    }

    public function getCityForMergeByLocation(shopRegionsLocation $location)
    {
        $settings = shopRegionsSettings::getInstance();

        if ($settings->unregistered_city_behavior == shopRegionsSettings::UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CURRENT) {
            $storefront = $this->storefront_service->getClosestStorefront();
            $city_collection = new shopRegionsCityCollection();
            $default_raw_city = $city_collection->getDefaultForStorefront($storefront);

            if (!$default_raw_city) {
                return null;
            }

            return shopRegionsCity::build($default_raw_city);
        } elseif ($settings->unregistered_city_behavior == shopRegionsSettings::UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CLUSTER) {
            $storefront = $this->storefront_service->getDefaultStorefront();
            $city_collection = new shopRegionsCityCollection();
            $default_raw_city = $city_collection->getDefaultForStorefront($storefront);

            if (!$default_raw_city) {
                return null;
            }

            return shopRegionsCity::build($default_raw_city);
        } elseif ($settings->unregistered_city_behavior == shopRegionsSettings::UNREGISTERED_CITY_BEHAVIOR_CLOSEST) {
            $closest_city = $this->getClosestCity($location->getLat(), $location->getLon());

            if (!$closest_city) {
                return null;
            }

            return shopRegionsCity::build($closest_city);
        } elseif ($settings->unregistered_city_behavior == shopRegionsSettings::UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CLOSEST) {
            $closest_city = $this->getClosestCity($location->getLat(), $location->getLon());

            if (!$closest_city) {
                return null;
            }

            $city_collection = new shopRegionsCityCollection();
            $default_raw_city = $city_collection->getDefaultForStorefront($closest_city['storefront']);

            if (!$default_raw_city) {
                return null;
            }

            return shopRegionsCity::build($default_raw_city);
        } else {
            throw new waException("Unknown unregistered_city_behavior: {$settings->unregistered_city_behavior}");
        }
    }

    public function getClosestCityByLocation(shopRegionsLocation $location)
    {
        $closest_city = $this->getClosestCity($location->getLat(), $location->getLon());

        if (!$closest_city) {
            return null;
        }

        return shopRegionsCity::build($closest_city);
    }

    private function getClosestCity($lat, $lon)
    {
        $collection = new shopRegionsCityCollection();
        $settings = shopRegionsSettings::getInstance();

        if ($settings->group_by_domain) {
            $domain = $this->storefront_service->getCurrentDomain();
            $storefronts = $this->storefront_service->getClusterStorefronts($domain);
            $collection->withStorefronts($storefronts);
        }

        $cities = $collection->enabledOnly()->getCities();
        $min_distance = null;
        $min_distance_city = null;

        foreach ($cities as $city) {
            if (!is_numeric($city['geo_lat']) || !is_numeric($city['geo_lon'])) {
                continue;
            }

            $distance = shopRegionsGeoDistanceCalculator::distance($lat, $lon, $city['geo_lat'], $city['geo_lon']);

            if (is_null($min_distance) || $distance < $min_distance) {
                $min_distance = $distance;
                $min_distance_city = $city;
            }
        }

        return $min_distance_city;
    }
}
