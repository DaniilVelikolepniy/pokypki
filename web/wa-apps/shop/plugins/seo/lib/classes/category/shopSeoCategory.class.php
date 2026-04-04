<?php

class shopSeoCategory implements ArrayAccess
{
    private $storefront;
    private $category_id;
    private $ttl;
    private $data = [];

    public function __construct($storefront, $category_id, $ttl)
    {
        $this->storefront = $storefront;
        $this->category_id = $category_id;
        $this->ttl = $ttl;
    }

    #[\ReturnTypeWillChange]
    public function offsetExists($offset)
    {
        return !is_null($this->offsetGet($offset));
    }

    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        if (!array_key_exists($offset, $this->data)) {
            if ($offset === 'products_count') {
                $this->loadProductsCount();
            } elseif (in_array($offset, ['min_price', 'min_price_without_currency', 'max_price', 'max_price_without_currency'])) {
                $this->loadPriceRange();
            }
        }

        return ifset($this->data, $offset, null);
    }

    #[\ReturnTypeWillChange]
    public function offsetSet($offset, $value)
    {
        $this->data[$offset] = $value;
    }

    #[\ReturnTypeWillChange]
    public function offsetUnset($offset)
    {
        unset($this->data[$offset]);
    }

    private function loadProductsCount()
    {
        $this->data['products_count'] = $this->getProductsCount();
    }

    private function getProductsCount()
    {
        $cache = wa('shop')->getCache();

        if (!$cache || !$this->ttl) {
            return $this->getProductsCountWithoutCache();
        }

        $key = sprintf(
            'plugins/seo/category_products_data/%s/products_count',
            md5(json_encode(['storefront' => $this->storefront, 'category_id' => $this->category_id]))
        );
        $result = $cache->get($key);

        if ($result === null) {
            $result = $this->getProductsCountWithoutCache();
            $cache->set($key, $result, $this->ttl);
        }

        return $result;
    }

    private function getProductsCountWithoutCache()
    {
        $collection = new shopProductsCollection('category/' . $this->category_id);

        return $collection->count();
    }

    private function loadPriceRange()
    {
        $price_range = $this->getPriceRange();

        $this->data['min_price'] = shop_currency($price_range['min']);
        $this->data['min_price_without_currency'] = shop_currency($price_range['min'], null, null, false);
        $this->data['max_price'] = shop_currency($price_range['max']);
        $this->data['max_price_without_currency'] = shop_currency($price_range['max'], null, null, false);
    }

    private function getPriceRange()
    {
        $cache = wa('shop')->getCache();

        if (!$cache || !$this->ttl) {
            return $this->getPriceRangeWithoutCache();
        }

        $key = sprintf(
            'plugins/seo/category_products_data/%s/price_range',
            md5(json_encode(['storefront' => $this->storefront, 'category_id' => $this->category_id]))
        );
        $result = $cache->get($key);

        if ($result === null) {
            $result = $this->getPriceRangeWithoutCache();
            $cache->set($key, $result, $this->ttl);
        }

        return $result;
    }

    private function getPriceRangeWithoutCache()
    {
        $collection = new shopSeoWaProductsCollection('category/' . $this->category_id);

        return $collection->getPriceRangeWithoutZero();
    }

    public function assign($array)
    {
        $this->data = array_merge($this->data, $array);

        return $this;
    }
}
