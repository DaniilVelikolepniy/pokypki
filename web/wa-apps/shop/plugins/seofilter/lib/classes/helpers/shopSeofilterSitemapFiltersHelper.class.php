<?php

class shopSeofilterSitemapFiltersHelper
{
    private static $categories;
    private static $category_routes;

    private $storefront_config;
    private $cache_repository;
    private $seofilter_url;
    private $tree_settings;

    public function __construct($route)
    {
        $this->storefront_config = new shopSeofilterStorefrontConfig($route['domain'], $route);
        $this->cache_repository = new shopSeofilterSitemapCacheRepository();
        $settings = shopSeofilterBasicSettingsModel::getSettings();
        $this->seofilter_url = new shopSeofilterFilterUrl($settings->url_type, $route['url_type'], null, $route['domain'], $route);
        $this->tree_settings = new shopSeofilterFilterTreeSettings();
    }

    public function getCategoryFilters($absolute)
    {


        $filters = $this->cache_repository->getAllFiltersCollection()
            ->setStorefront($this->storefront_config->getStorefront())
            ->setProductTypesHash($this->storefront_config->getProductTypesHash())
            ->setIsShowOutOfStock($this->storefront_config->isShowOutOfStock());

        $categories_filters = [];
        $ar = new shopSeofilterFilter();
        $storefront = $this->storefront_config->getStorefront();
        foreach ($filters->createIterator() as $filter) {
            $_filter = $ar->getById($filter->getId());
            $_category_id = $filter->getCategoryId();
            $category = $this->getCategory($_category_id);
            $full_url = $this->seofilter_url->getFrontendPageUrl($category, $filter->getUrl(), $absolute);

            if (
                $this->tree_settings->isFilterEnabled(
                    $storefront,
                    $_category_id,
                    $_filter
                )
            ) {
                $categories_filters[$_category_id][$filter->getId()] = array(
                    'id' => '-' . $_category_id . $filter->getId(),
                    'parent_id' => $_category_id,
                    'name' => $filter->getSeoName(),
                    'url' => $full_url,
                );
            }
        }

        return $categories_filters;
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
}
