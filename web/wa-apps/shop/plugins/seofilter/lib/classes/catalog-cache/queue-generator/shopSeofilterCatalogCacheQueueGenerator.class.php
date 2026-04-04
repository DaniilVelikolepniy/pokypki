<?php

class shopSeofilterCatalogCacheQueueGenerator
{
    private static $cached_categories_filters = [];

    private $queue;

    private $category_storage;
    private $filter_value_model;
    private $filter_feature_value_range_model;

    public function __construct(shopSeofilterCatalogCacheQueue $queue)
    {
        $this->queue = $queue;

        $this->category_storage = new shopSeofilterWaCategoryStorage();
        $this->filter_value_model = new shopSeofilterFilterFeatureValueModel();
        $this->filter_feature_value_range_model = new shopSeofilterFilterFeatureValueRangeModel();
    }

    public function generate()
    {
        $this->queue->markAsNew();

        $filters = $this->getCategoryFilters($this->queue->getCategoryId());

        $items = [];
        foreach ($filters as $filter) {
            $items[] = new shopSeofilterCatalogCacheQueuePushedItem(
                $filter['id'],
                $filter['feature_values_count'],
                $filter['feature_value_ranges_count']
            );

            if (count($items) > 50) {
                $this->queue->pushChunk($items);
                $items = [];
            }
        }

        $this->queue->pushChunk($items);
    }

    private function getCategoryFilters($category_id)
    {
        if (!array_key_exists($category_id, self::$cached_categories_filters)) {
            self::$cached_categories_filters = [];
            self::$cached_categories_filters[$category_id] = $this->fetchCategoryFilters($category_id);
        }

        return self::$cached_categories_filters[$category_id];
    }

    private function fetchCategoryFilters($category_id)
    {
        $category = $this->category_storage->getCategory($category_id);
        if (!$category || !$category->isShown()) {
            return [];
        }

        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder
            ->setSelect('f.id, f.feature_values_count, f.feature_value_ranges_count')
            ->setCategoryId($category_id)
            ->setSort('f.feature_values_count');

        $filters = $query_builder->build()->fetchAll();

        $settings = shopSeofilterBasicSettingsModel::getSettings();
        if ($settings->consider_category_filters) {
            $this->removeFiltersByCategoryFilters($category_id, $filters);
        }

        return $filters;
    }

    private function removeFiltersByCategoryFilters($category_id, &$filters)
    {
        $allowed_feature_ids = $this->category_storage->getFilterFeatureIds($category_id);

        if (count($filters) === 0 || count($allowed_feature_ids) === 0) {
            $filters = [];

            return;
        }
        $allowed_feature_ids = array_fill_keys($allowed_feature_ids, true);

        $filters_map = [];
        foreach (array_keys($filters) as $index) {
            $filters_map[$filters[$index]['id']] = $index;

            if (count($filters_map) === 100) {
                $this->removeFiltersByAllowedFeatureIds($filters, $filters_map, $allowed_feature_ids);

                $filters_map = [];
            }
        }

        $this->removeFiltersByAllowedFeatureIds($filters, $filters_map, $allowed_feature_ids);
    }

    private function removeFiltersByAllowedFeatureIds(&$filters, array $filters_map, array $allowed_feature_ids)
    {
        $values_by_filter = $this->getValuesByFilter(array_keys($filters_map));

        foreach ($values_by_filter as $filter_id => $values) {
            foreach ($values as $feature_id) {
                if (!array_key_exists($feature_id, $allowed_feature_ids) && array_key_exists($filter_id, $filters_map)) {
                    unset($filters[$filters_map[$filter_id]]);
                    unset($filters_map[$filter_id]);
                }
            }
        }

        $range_values_by_filter = $this->getRangeValuesByFilter(array_keys($filters_map));

        foreach ($range_values_by_filter as $filter_id => $values) {
            foreach ($values as $feature_id) {
                if (!array_key_exists($feature_id, $allowed_feature_ids)) {
                    unset($filters[$filters_map[$filter_id]]);
                }
            }
        }
    }

    const VALUES_BY_FILTER_SIZE = 10000;
    private static $values_by_filter = [];
    private static $range_values_by_filter = [];

    private function getValuesByFilter($filter_ids)
    {
        $clear_cached = count(self::$values_by_filter) > self::VALUES_BY_FILTER_SIZE;
        $values_by_filter = [];
        $to_fetch = [];

        foreach ($filter_ids as $id) {
            if (!array_key_exists($id, self::$values_by_filter)) {
                $to_fetch[] = $id;
            } elseif ($clear_cached) {
                $values_by_filter = &self::$values_by_filter[$id];
            }
        }

        if ($clear_cached) {
            self::$values_by_filter = $values_by_filter;
        }

        if (count($to_fetch) > 0) {
            $fetched = $this->filter_value_model
                ->select('filter_id,feature_id')
                ->where('filter_id IN (:ids)', ['ids' => $to_fetch])
                ->fetchAll('filter_id', 2);

            foreach ($fetched as $filter_id => &$value) {
                self::$values_by_filter[$filter_id] = &$value;
                $values_by_filter[$filter_id] = &$value;
            }
        }

        return $values_by_filter;
    }

    private function getRangeValuesByFilter($filter_ids)
    {
        $clear_cached = count(self::$range_values_by_filter) > self::VALUES_BY_FILTER_SIZE;
        $range_values_by_filter = [];
        $to_fetch = [];

        foreach ($filter_ids as $id) {
            if (!array_key_exists($id, self::$range_values_by_filter)) {
                $to_fetch[] = $id;
            } elseif ($clear_cached) {
                $range_values_by_filter = &self::$range_values_by_filter[$id];
            }
        }

        if ($clear_cached) {
            self::$range_values_by_filter = $range_values_by_filter;
        }

        if (count($to_fetch) > 0) {
            $fetched = $this->filter_feature_value_range_model
                ->select('filter_id,feature_id')
                ->where('filter_id IN (:ids)', ['ids' => array_keys($to_fetch)])
                ->fetchAll('filter_id', 2);

            foreach ($fetched as $filter_id => &$value) {
                self::$range_values_by_filter[$filter_id] = &$value;
                $range_values_by_filter[$filter_id] = &$value;
            }
        }

        return $range_values_by_filter;
    }
}
