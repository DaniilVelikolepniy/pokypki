<?php

class shopSeofilterStorefrontConfig
{
    private $domain;
    private $route;

    private $product_types_hash = null;

    public function __construct($domain, $route)
    {
        $this->domain = $domain;
        $this->route = $route;
    }

    public function isShowOutOfStock()
    {
        return ifset($this->route, 'drop_out_of_stock', '0') != '2';
    }

    public function getUrlType()
    {
        return ifset($this->route, 'url_type', '0');
    }

    public function getDomain()
    {
        return $this->domain;
    }

    public function getRoute()
    {
        return $this->route;
    }

    public function getUrl()
    {
        return ifset($this->route, 'url', '*');
    }

    /**
     * @return string
     */
    public function getProductTypesHash()
    {
        if ($this->product_types_hash === null) {
            $this->product_types_hash = shopSeofilterCatalogCacheHelper::productTypesHash($this->getProductTypeIds());
        }

        return $this->product_types_hash;
    }

    /**
     * @return int[]
     */
    public function getProductTypeIds()
    {
        $type_ids = ifset($this->route, 'type_id', '0');

        return is_array($type_ids) && count($type_ids) > 0
            ? array_map('intval', $type_ids)
            : [];
    }

    public function getStorefront()
    {
        return $this->domain . '/' . ifset($this->route, 'url', '*');
    }
}
