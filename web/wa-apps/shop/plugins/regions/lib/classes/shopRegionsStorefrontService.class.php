<?php

class shopRegionsStorefrontService
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new shopRegionsStorefrontService(
                shopRegionsSettings::getInstance()
            );
        }

        return self::$instance;
    }

    private $settings;

    public function __construct(shopRegionsSettings $settings)
    {
        $this->settings = $settings;
    }

    public function getDefaultStorefront()
    {
        if ($this->settings->group_by_domain) {
            $domain = $this->getClusterDomainByDomain($this->getCurrentDomain());
            $storefront = $this->getShortestStorefront($domain);

            if ($storefront) {
                return $storefront;
            }

            return $this->getShortestStorefront(null, ".{$domain}");
        } else {
            return $this->getShortestStorefront();
        }
    }

    public function getClosestStorefront()
    {
        $current_storefront = $this->getCurrentStorefront();

        if ($current_storefront) {
            return $current_storefront;
        }

        list($domain, $url) = explode('/', $this->getCurrentRoute(), 2);
        $domain_path = $this->getDomainPathByDomain($domain);
        $url_prefixes = $this->getUrlPrefixes($url);

        foreach ($domain_path as $_domain) {
            foreach ($url_prefixes as $url_prefix) {
                $storefront = $this->getShortestStorefront($_domain, null, $url_prefix);

                if ($storefront) {
                    return $storefront;
                }
            }
        }

        return null;
    }

    private function getUrlPrefixes($route_url)
    {
        $url_prefix = preg_replace('/\*$/', '', $route_url);
        $result = [];

        do {
            $url_prefix = preg_replace('/[^\/]*\/$/', '', $url_prefix);
            $result[] = $url_prefix;
        } while ($url_prefix !== '');

        return $result;
    }

    private function getShortestStorefront($exact_domain = null, $domain_suffix = null, $url_prefix = null)
    {
        $storefronts = $this->getAllStorefronts();
        $storefront = null;

        foreach ($storefronts as $_storefront) {
            if ($exact_domain !== null || $domain_suffix !== null || $url_prefix !== null) {
                list($_domain, $url) = explode('/', $_storefront, 2);

                if ($exact_domain !== null) {
                    if ($_domain !== $exact_domain) {
                        continue;
                    }
                }

                if ($domain_suffix !== null) {
                    if (strrpos($_domain, $domain_suffix) !== strlen($_domain) - strlen($domain_suffix)) {
                        continue;
                    }
                }

                if ($url_prefix !== null) {
                    if ($url_prefix !== '' && strpos($url, $url_prefix) !== 0) {
                        continue;
                    }
                }
            }

            if (!$storefront || mb_strlen($_storefront) < mb_strlen($storefront)) {
                $storefront = $_storefront;
            }
        }

        return $storefront;
    }

    public function getDomainAndRoute($storefront)
    {
        $routes_by_domain = wa()->getRouting()->getByApp('shop');

        foreach ($routes_by_domain as $domain => $routes) {
            foreach ($routes as $route) {
                if ("{$domain}/{$route['url']}" === $storefront) {
                    return [$domain, $route];
                }
            }
        }

        return [null, null];
    }

    public function getAllStorefronts()
    {
        $routes_by_domain = wa()->getRouting()->getByApp('shop');
        $result = [];

        foreach ($routes_by_domain as $domain => $routes) {
            foreach ($routes as $route) {
                $result[] = "{$domain}/{$route['url']}";
            }
        }

        return $result;
    }

    private function getAllDomains()
    {
        $domains = [];

        foreach (wa()->getRouting()->getDomains() as $domain) {
            $domain = explode('/', $domain, 2)[0];

            if (!isset($domains[$domain])) {
                $domains[$domain] = true;
            }
        }

        return array_keys($domains);
    }

    private function getClusterDomainByDomain($domain)
    {
        $path = $this->getDomainPathByDomain($domain);

        if (!$path) {
            return null;
        }

        return end($path);
    }

    private function getDomainPathByDomain($domain)
    {
        $domains = array_fill_keys($this->getAllDomains(), 1);
        $path = [];

        if (isset($domains[$domain])) {
            $path[] = $domain;
        }

        while ($domain != '') {
            list(, $domain) = explode('.', $domain, 2);

            if (isset($domains[$domain])) {
                $path[] = $domain;
            }
        }

        return $path;
    }

    public function getCurrentDomain()
    {
        return explode('/', wa()->getRouting()->getDomain(), 2)[0];
    }

    private function getCurrentStorefront()
    {
        $route = wa()->getRouting()->getRoute();

        if ($route['app'] !== 'shop') {
            return null;
        }

        return wa()->getRouting()->getDomain() . '/' . $route['url'];
    }

    private function getCurrentRoute()
    {
        $route = wa()->getRouting()->getRoute();

        return wa()->getRouting()->getDomain() . '/' . $route['url'];
    }

    public function getClusterStorefronts($domain)
    {
        $cluster_domain = $this->getClusterDomainByDomain($domain);
        $suffix = ".{$cluster_domain}";
        $storefronts = $this->getAllStorefronts();
        $result = [];

        foreach ($storefronts as $storefront) {
            $_domain = explode('/', $storefront, 2)[0];

            if ($_domain === $cluster_domain) {
                $result[] = $storefront;
            } elseif (strrpos($_domain, $suffix) === strlen($_domain) - strlen($suffix)) {
                $result[] = $storefront;
            }
        }

        return $result;
    }
}
