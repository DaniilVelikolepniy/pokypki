<?php

class shopSeofilterSitemapCachedSitemap implements shopSeofilterISitemap
{
    const PRIORITY = 0.6;
    const LIMIT = 30000;

    private static $categories;
    private static $category_routes;

    private $count_links;

    private $route;
    private $currency;
    private $consider_category_filters;
    private $storefront_config;
    private $in_stock_only;
    private $seofilter_url;
    private $cache_repository;
    private $tree_settings;

    public function __construct($route, $currency, $consider_category_filters)
    {
        $this->route = $route;
        $this->currency = strtoupper($currency);
        $this->consider_category_filters = $consider_category_filters;
        $this->storefront_config = new shopSeofilterStorefrontConfig($route['domain'], $route);
        $this->in_stock_only = array_key_exists('drop_out_of_stock', $route) && $route['drop_out_of_stock'] == 2;
        $settings = shopSeofilterBasicSettingsModel::getSettings();
        $this->seofilter_url = new shopSeofilterFilterUrl($settings->url_type, isset($route['url_type']) ? $route['url_type'] : '0', null, $route['domain'], $route);
        $this->cache_repository = new shopSeofilterCatalogCacheRepository();
        $this->tree_settings = new shopSeofilterFilterTreeSettings();
    }

    public function generate($page = 1)
    {
        return $page === self::ALL_URLS
            ? $this->generateWhole()
            : $this->generatePage($page);
    }

    public function generateWhole()
    {
        $filters = $this->buildFiltersCollection()->createIterator();

        return $this->generateUrls($filters);
    }

    /**
     * @param int $page
     */
    public function generatePage($page)
    {
        $filters = $this->buildFiltersCollection()->createIterator();

        return $this->generateUrls($filters, $page);
    }

    private function getCategory($category_id)
    {
        $this->cacheCategoriesWithRoutes();

        $is_shown = array_key_exists($category_id, self::$categories) && self::$categories[$category_id]['status'] == '1';

        $is_enabled_on_storefront = !array_key_exists($category_id, self::$category_routes)
            || array_key_exists($this->storefront_config->getStorefront(), self::$category_routes[$category_id]);

        return $is_shown && $is_enabled_on_storefront
            ? self::$categories[$category_id]
            : null;
    }

    public function countPages()
    {
        $count = $this->countLinks();

        return ceil($count / self::LIMIT - 1e-6);
    }

    public function countLinks()
    {
        if (!isset($this->count_links)) {
            $this->count_links = $this->countLinksWithoutCache();
        }

        return $this->count_links;
    }

    private function countLinksWithoutCache()
    {
        $count = 0;
        $filters = $this->buildFiltersCollection()->createIterator();

        foreach ($filters as $cached_filter) {
            $category = $this->getCategory($cached_filter->getCategoryId());

            if ($category && $this->isFilterEnabled($cached_filter)) {
                $count++;
            }
        }

        return $count;
    }

    private function buildFiltersCollection()
    {
        return $this->cache_repository->getAllFiltersCollection()
            ->setStorefront($this->storefront_config->getStorefront())
            ->setProductTypesHash($this->storefront_config->getProductTypesHash())
            ->setIsShowOutOfStock($this->storefront_config->isShowOutOfStock());
    }

    private function cacheCategoriesWithRoutes()
    {
        if (is_array(self::$category_routes)) {
            return;
        }

        $category_model = new shopCategoryModel();
        $category_route_model = new shopCategoryRoutesModel();

        self::$categories = $category_model->select('id,url,full_url,status')->fetchAll('id');

        $rows = $category_route_model->select('*')->query();

        self::$category_routes = [];

        foreach ($rows as $row) {
            $category_id = $row['category_id'];
            $storefront = $row['route'];

            if (!array_key_exists($category_id, self::$categories)) {
                continue;
            }

            if (!array_key_exists($category_id, self::$category_routes)) {
                self::$category_routes[$category_id] = [];
            }

            self::$category_routes[$category_id][$storefront] = true;
        }
    }

    private function generateUrls($filters, $page = null)
    {
        $lastmod = date('Y-m-d H:i:s');
        $skipped = null;
        $count = null;
        $offset = null;
        $limit = null;

        if ($page !== null) {
            $skipped = 0;
            $count = 0;
            $offset = (intval($page) - 1) * self::LIMIT;
            $limit = self::LIMIT;
        }

        foreach ($filters as $cached_filter) {
            $category = $this->getCategory($cached_filter->getCategoryId());

            if ($category && $this->isFilterEnabled($cached_filter)) {
                if (isset($offset) && $offset < $skipped) {
                    $skipped++;
                    continue;
                }

                yield $this->generateUrl($category, $cached_filter->getUrl(), $lastmod);

                if (isset($limit)) {
                    $count++;

                    if ($count == $limit) {
                        break;
                    }
                }
            }
        }
    }

    private function isFilterEnabled(shopSeofilterCachedCategoryFilter $cached_filter)
    {
        $storefront = $this->storefront_config->getStorefront();
        $category_id = $cached_filter->getCategoryId();
        $ar = new shopSeofilterFilter();
        $filter = $ar->getById($cached_filter->getId());

        return $this->tree_settings->isPluginEnabledOnStorefrontCategory(
            $storefront,
            $category_id
        ) && $this->tree_settings->isFilterEnabled(
            $storefront,
            $category_id,
            $filter
        );
    }

    /**
     * @param array $category
     * @param string $filter_url
     * @param string $lastmod
     */
    private function generateUrl($category, $filter_url, $lastmod)
    {
        $url = $this->seofilter_url->getFrontendPageUrl($category, $filter_url, true);

        return array(
            'loc' => $url,
            'lastmod' => $lastmod,
            'changefreq' => shopSitemapConfig::CHANGE_WEEKLY,
            'priority' => self::PRIORITY,
        );
    }
}
