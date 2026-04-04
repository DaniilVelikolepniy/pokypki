<?php

class shopSeofilterFrontendCategoryInteractor
{
    private $model;
    private $category_model;
    private $storefront_config_repository;
    private $cache_repository;
    private $filter_tree_category_settings_model;
    private $filter_tree_category_feature_settings_model;

    public function __construct()
    {
        $this->model = new waModel();
        $this->category_model = new shopCategoryModel();
        $this->storefront_config_repository = new shopSeofilterWaStorefrontConfigRepository();
        $this->cache_repository = new shopSeofilterCatalogCacheRepository();


        $this->filter_tree_category_settings_model = new shopSeofilterFilterTreeCategorySettingsModel();
        $this->filter_tree_category_feature_settings_model = new shopSeofilterFilterTreeCategoryFeatureSettingsModel();
    }

    /**
     * @param shopSeofilterWaCategoryTemplateFiltersVariable $template_filters
     * @param string $storefront
     * @param int $category_id
     * @param shopSeofilterFilter|null $current_filter
     * @throws shopSeofilterInvalidStorefront
     */
    public function prepareTemplateFilters(shopSeofilterWaCategoryTemplateFiltersVariable $template_filters, $storefront, $category_id, $current_filter = null)
    {
        $storefront_config = $this->storefront_config_repository->getStorefrontConfig($storefront);

        if ($template_filters->isEmpty() || $this->isSeofilterDisabled($storefront_config, $category_id)) {
            return;
        }

        $category = $this->fetchCategory($category_id);
        if (!$category) {
            return;
        }

        $cached_filters = $this->getCachedFilters($category_id, $current_filter, $storefront_config);
        $filter_url = $this->buildFilterUrl($storefront_config);

        foreach ($cached_filters as $filter) {
            if (
                $template_filters->haveFeatureValue($filter->getFeatureId(), $filter->getValueId())
                && $this->isSeofilterFeatureFiltrationEnabled($storefront_config, $category_id, $filter->getFeatureId())
            ) {
                $frontend_url = $filter_url->getFrontendPageUrl($category, $filter->getUrl());
                $template_filters->addSeofilterUrl($filter->getFeatureId(), $filter->getValueId(), $filter->getId(), $frontend_url);
            }
        }
    }

    private function isSeofilterDisabled(shopSeofilterStorefrontConfig $storefront_config, $category_id)
    {
        $rows = $this->filter_tree_category_settings_model
            ->select('storefront,enabled_for_storefronts')
            ->where('category_id = :id', ['id' => $category_id])
            ->fetchAll('storefront');

        if (count($rows) === 0) {
            return false;
        }

        if (
            isset($rows['*'])
            && $rows['*']['enabled_for_storefronts'] === shopSeofilterFilterTreeSettingsStorage::STOREFRONT_SELECTION_MODE_NONE
        ) {
            return true;
        }

        $first = reset($rows);
        if ($first['enabled_for_storefronts'] === shopSeofilterFilterTreeSettingsStorage::STOREFRONT_SELECTION_MODE_LISTED) {
            return !isset($rows[$storefront_config->getStorefront()]);
        } else {
            return false;
        }
    }

    private function fetchCategory($category_id)
    {
        return $this->category_model->getById($category_id);
    }

    private function getCachedFilters($category_id, $current_filter, shopSeofilterStorefrontConfig $storefront_config)
    {
        $cached_filters_collection = $this->cache_repository->getCategoriesFiltersCollection();

        $cached_filters_collection
            ->setStorefront($storefront_config->getStorefront())
            ->setCategoryId($category_id)
            ->setProductTypesHash($storefront_config->getProductTypesHash())
            ->ignoreRangeFilters()
            ->setShownOutOfStock($storefront_config->isShowOutOfStock());

        if ($current_filter) {
            $cached_filters_collection->setCurrentFiltration($current_filter);
        } else {
            $cached_filters_collection
                ->setFeatureValuesCount(1)
                ->setFeatureValueRangesCount(0);
        }

        return $cached_filters_collection->createIterator();
    }

    private function buildFilterUrl(shopSeofilterStorefrontConfig $storefront_config)
    {
        $plugin_settings = shopSeofilterBasicSettingsModel::getSettings();

        return new shopSeofilterFilterUrl(
            $plugin_settings->url_type,
            $storefront_config->getUrlType(),
            null,
            $storefront_config->getDomain(),
            $storefront_config->getRoute()
        );
    }

    private function isSeofilterFeatureFiltrationEnabled(shopSeofilterStorefrontConfig $storefront_config, $category_id, $feature_id)
    {
        $rows = $this->filter_tree_category_feature_settings_model
            ->select('storefront,enabled_for_storefronts')
            ->where('category_id = :c_id', ['c_id' => $category_id])
            ->where('feature_id = :f_id', ['f_id' => $feature_id])
            ->fetchAll('storefront');

        if (count($rows) === 0) {
            return true;
        }

        if (
            isset($rows['*'])
            && $rows['*']['enabled_for_storefronts'] === shopSeofilterFilterTreeSettingsStorage::STOREFRONT_SELECTION_MODE_NONE
        ) {
            return false;
        }

        $first = reset($rows);
        if ($first['enabled_for_storefronts'] === shopSeofilterFilterTreeSettingsStorage::STOREFRONT_SELECTION_MODE_LISTED) {
            return isset($rows[$storefront_config->getStorefront()]);
        } else {
            return true;
        }
    }

    /**
     * @param string $storefront
     * @param int $category_id
     * @param shopSeofilterFilter $filter
     * @return bool
     * @throws shopSeofilterInvalidStorefront
     */
    public function isFilterHaveProducts($storefront, $category_id, $filter)
    {
        $storefront_config = $this->storefront_config_repository->getStorefrontConfig($storefront);
        $cached_filters_collection = $this->cache_repository->getCategoriesFiltersCollection();

        $cached_filters_collection
            ->setStorefront($storefront_config->getStorefront())
            ->setCategoryId($category_id)
            ->setProductTypesHash($storefront_config->getProductTypesHash())
            ->setShownOutOfStock($storefront_config->isShowOutOfStock())
            ->setFeatureValuesCount($filter->feature_values_count)
            ->setFeatureValueRangesCount($filter->feature_value_ranges_count)
            ->setFilterId($filter->id);

        $cached_filter = $cached_filters_collection->getFirst();

        return !!$cached_filter;
    }
}
