<?php

class shopSeofilterWaEnv
{
    protected $current_storefront;

    /**
     * @return waRouting
     */
    protected function getRouting()
    {
        if (!isset($this->routing)) {
            $this->routing = wa()->getRouting();
        }

        return $this->routing;
    }

    /**
     * @return string
     */
    public function getCurrentStorefront()
    {
        if (!isset($this->current_storefront)) {
            $route = $this->getRouting()->getRoute();

            if ($route['app'] === 'shop') {
                $domain = $this->getRouting()->getDomain();
                $url = $domain . '/' . $route['url'];

                $this->current_storefront = $url;
            } else {
                return null;
            }
        }

        return $this->current_storefront;
    }
}
