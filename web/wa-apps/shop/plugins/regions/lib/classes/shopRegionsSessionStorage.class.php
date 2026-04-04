<?php

class shopRegionsSessionStorage
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self(wa()->getStorage());
        }

        return self::$instance;
    }

    private $storage;

    public function __construct(waSessionStorage $storage)
    {
        $this->storage = $storage;
    }

    public function getLocation($storefront)
    {
        $location_by_storefront = $this->storage->get('shop/plugins/regions/location_by_storefront');

        if (!isset($location_by_storefront[$storefront])) {
            return null;
        }

        return unserialize($location_by_storefront[$storefront]);
    }

    public function setLocation($storefront, $info)
    {
        $location_by_storefront = $this->storage->get('shop/plugins/regions/location_by_storefront');

        if (!is_array($location_by_storefront)) {
            $location_by_storefront = [];
        }

        $location_by_storefront[$storefront] = serialize($info);
        $this->storage->set('shop/plugins/regions/location_by_storefront', $location_by_storefront);
    }

    public function getDetectedLocation()
    {
        $detected_location = $this->storage->get('shop/plugins/regions/detected_location');

        if (!$detected_location) {
            return null;
        }

        return unserialize($detected_location);
    }

    public function hasDetectedLocation()
    {
        $detected_location = $this->storage->get('shop/plugins/regions/detected_location');

        return $detected_location !== null;
    }

    public function setDetectedLocation($location)
    {
        $this->storage->set('shop/plugins/regions/detected_location', serialize($location));
    }

    public function isConfirmedLocation()
    {
        return boolval($this->storage->get('shop/plugins/regions/confirmed_location'));
    }

    public function setConfirmedLocation($confirmed)
    {
        $this->storage->set('shop/plugins/regions/confirmed_location', $confirmed);
    }
}
