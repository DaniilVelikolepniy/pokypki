<?php

class shopSeofilterWaStorefrontConfigRepository
{
    private static $storefront_configs = [];

    /**
     * @param string $storefront
     * @return shopSeofilterStorefrontConfig
     * @throws shopSeofilterInvalidStorefront
     */
    public function getStorefrontConfig($storefront)
    {
        if (!array_key_exists($storefront, self::$storefront_configs)) {
            self::$storefront_configs[$storefront] = $this->buildStorefrontConfig($storefront);
        }

        return self::$storefront_configs[$storefront];
    }

    /**
     * @param $storefront
     * @return shopSeofilterStorefrontConfig
     * @throws shopSeofilterInvalidStorefront
     */
    private function buildStorefrontConfig($storefront)
    {
        $routing = wa('shop')->getRouting();

        foreach ($routing->getByApp('shop') as $domain => $routes) {
            foreach ($routes as $route) {
                $s = $domain . '/' . ifset($route, 'url', '*');

                if ($storefront === $s) {
                    return new shopSeofilterStorefrontConfig($domain, $route);
                }
            }
        }

        throw new shopSeofilterInvalidStorefront($storefront);
    }

    /**
     * @return shopSeofilterStorefrontConfig[]
     */
    public function getAll()
    {
        $routing = wa('shop')->getRouting();

        $storefronts = [];
        foreach ($routing->getByApp('shop') as $domain => $routes) {
            foreach ($routes as $route) {
                $s = $domain . '/' . ifset($route, 'url', '*');

                $storefronts[] = new shopSeofilterStorefrontConfig($domain, $route);
            }
        }

        return $storefronts;
    }
}
