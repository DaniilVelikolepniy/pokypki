<?php

class shopSeofilterCategoryUrl
{
    const CATEGORY_URL_TEMPLATE = '%category_url%';

    private static $instance = null;
    private $category_storefront = [];

    /**
     * @return shopSeofilterCategoryUrl
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new shopSeofilterCategoryUrl();
        }

        return self::$instance;
    }

    public function getByDomain($domain, $route_url, $absolute = false)
    {
        $storefront = $domain . '/' . $route_url;
        $key = $absolute ? 'absolute' : 'relative';

        if (!isset($this->category_storefront[$storefront])) {
            $this->category_storefront[$storefront] = [];
        }

        if (!isset($this->category_storefront[$storefront][$key])) {
            $this->category_storefront[$storefront][$key] = wa()->getRouteUrl(
                'shop/frontend/category',
                [
                    'category_url' => self::CATEGORY_URL_TEMPLATE
                ],
                $absolute,
                $domain,
                $route_url
            );
        }

        return $this->category_storefront[$storefront][$key];
    }

    public function getRootUrlByDomain($domain, $route_url)
    {
        $category_relative_url = $this->getByDomain($domain, $route_url);
        $relative_url = str_replace(self::CATEGORY_URL_TEMPLATE . '/', '', $category_relative_url);

        return ltrim($relative_url, '/');
    }
}
