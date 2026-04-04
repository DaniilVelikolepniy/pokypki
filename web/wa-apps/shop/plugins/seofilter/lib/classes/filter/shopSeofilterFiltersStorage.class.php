<?php

/**
 * Хранилище фильтров
 */
class shopSeofilterFiltersStorage implements shopSeofilterIFiltersStorage
{
    /** @var shopSeofilterFilter[] */
    private static $filters = array();

    /**
     * @param $filter_id
     * @return shopSeofilterFilter|null
     */
    public function getById($filter_id)
    {
        if (!array_key_exists($filter_id, self::$filters)) {
            $ar = new shopSeofilterFilter();

            self::$filters[$filter_id] = $ar->getById($filter_id);
        }

        return self::$filters[$filter_id];
    }

    /**
     * @param string $storefront
     * @param int $category_id
     * @return shopSeofilterFilter[]
     * @deprecated used in update script only
     */
    public function getAllForCategory($storefront, $category_id)
    {
        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder->setStorefront($storefront);
        $query_builder->setCategoryId($category_id);

        $filters = array();
        foreach ($query_builder->build() as $row) {
            $filter_id = $row['id'];

            if (!isset(self::$filters[$filter_id])) {
                self::$filters[$filter_id] = new shopSeofilterFilter($row);
            }

            $filters[$filter_id] = self::$filters[$filter_id];
        }

        return $filters;
    }

    /**
     * @param string $storefront
     * @param int $category_id
     * @param int $feature_values_count
     * @return shopSeofilterFilter[]
     */
    public function getFiltersWithNFeatureValuesForCategory($storefront, $category_id, $feature_values_count)
    {
        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder
            ->setStorefront($storefront)
            ->setCategoryId($category_id)
            ->setFeatureValuesCount($feature_values_count)
            ->setRangeFeatureValuesCount(0);

        $filters = array();
        foreach ($query_builder->build() as $row) {
            $filter_id = $row['id'];

            if (!isset(self::$filters[$filter_id])) {
                self::$filters[$filter_id] = new shopSeofilterFilter($row);
            }

            $filters[$filter_id] = self::$filters[$filter_id];
        }

        return $filters;
    }

    /**
     * @param string $storefront
     * @param int $category_id
     * @return int[]
     */
    public function getAllFilterIdsForCategory($storefront, $category_id)
    {
        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder->setStorefront($storefront);
        $query_builder->setCategoryId($category_id);

        $ids = array();

        foreach ($query_builder->build() as $row) {
            $ids[$row['id']] = (int)$row['id'];
        }

        return $ids;
    }

    public function getAllFilterIdsWithSingleValue()
    {
        $filter_model = new shopSeofilterFilterModel();

        $filter_rows = $filter_model
            ->select('id')
            ->where('feature_values_count = 1')
            ->where('feature_value_ranges_count = 0')
            ->query();

        $all_single_value_filter_ids = [];
        foreach ($filter_rows as $row) {
            $all_single_value_filter_ids[$row['id']] = $row['id'];
        }

        return $all_single_value_filter_ids;
    }

    /**
     * Возвращает фильтр по ID витрины, ID категории и URL фильтра
     *
     * @param string $storefront
     * @param int $category_id
     * @param string $filter_url
     * @return shopSeofilterFilter
     */
    public function getByUrl($storefront, $category_id, $filter_url)
    {
        if (trim($filter_url) !== $filter_url) {
            return null;
        }

        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder->setStorefront($storefront);
        $query_builder->setCategoryId($category_id);
        $query_builder->setFilterUrl($filter_url);

        $attributes = $query_builder->build()->fetchAssoc();
        if (!$attributes) {
            return null;
        }

        $filter_id = $attributes['id'];
        if (!isset(self::$filters[$filter_id])) {
            self::$filters[$filter_id] = new shopSeofilterFilter($attributes);
        }

        return self::$filters[$filter_id];
    }

    public function getByFilterParams($storefront, $category_id, $filter_params, $currency)
    {
        if (count($filter_params) == 0) {
            return null;
        }

        $hash = shopSeofilterFilterFeatureValuesHelper::hash($filter_params);

        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder->setStorefront($storefront);
        $query_builder->setCategoryId($category_id);
        $query_builder->setFeaturesValuesHash($hash);

        $query = $query_builder->build();

        $filters = array();
        foreach ($query as $row) {
            $filter_id = $row['id'];

            if (!isset(self::$filters[$filter_id])) {
                self::$filters[$filter_id] = new shopSeofilterFilter($row);
            }

            if (!self::$filters[$filter_id]->hasDeletedFeatureValues()) {
                $filters[] = self::$filters[$filter_id];
            }
        }

        if (count($filters) == 0) {
            return null;
        }

        $filter = shopSeofilterFilterFeatureValuesHelper::resolveHashCollision($filters, $filter_params, $currency);
        if ($filter === null) {
            $filter = shopSeofilterFilterFeatureValuesHelper::resolveHashCollisionAdvanced($filters, $filter_params, $currency);
        }

        return $filter;
    }

    /**
     * @param string $seo_name
     * @param string $url
     * @param array $categories
     * @param array $storefronts
     * @param string $feature_values_count
     * @param array $features
     * @param string $show_corrupted_filters
     * @param string $sort
     * @param string $order
     * @param int $offset
     * @param int $limit
     * @return shopSeofilterFilterCollection
     */
    public function backendList(
        $seo_name = '',
        $url = '',
        $categories = array(),
        $storefronts = array(),
        $feature_values_count = '',
        $features = array(),
        $show_corrupted_filters = '0',
        $sort = shopSeofilterFilter::DEFAULT_SORT,
        $order = shopSeofilterFilter::DEFAULT_ORDER,
        $offset = 0,
        $limit = 0
    ) {
        $filter = new shopSeofilterFilter();

        $filter_feature_value = new shopSeofilterFilterFeatureValue();
        $filter_feature_value_range = new shopSeofilterFilterFeatureValueRange();

        $filter_category = new shopSeofilterFilterCategory();
        $filter_storefront = new shopSeofilterFilterStorefront();

        $model = new waModel();
        $sort = $model->escape($sort);
        $order = $model->escape($order);

        $params = array();
        $join = array();
        $where = array();

        if (strlen(trim($seo_name)) != 0) {
            $where[] = 'f.seo_name LIKE \'' . $seo_name . '\'';
        }

        if (strlen(trim($url)) != 0) {
            $where[] = 'f.url LIKE \'' . $url . '\'';
        }

        if (count($categories) != 0) {
            $join['category'] = 'JOIN ' . $filter_category->tableName() . ' f_c ON f_c.filter_id = f.id';
            $where[] = 'f_c.category_id IN (:categories)';
            $params['categories'] = implode(',', $categories);
        }

        if (count($storefronts) != 0) {
            $escaped = array();
            foreach ($storefronts as $storefront) {
                $escaped[] = '\'' . $model->escape($storefront) . '\'';
            }

            $join['storefront'] = 'JOIN ' . $filter_storefront->tableName() . ' f_s ON f_s.filter_id = f.id';
            $where[] = 'f_s.storefront IN (' . implode(',', $escaped) . ')';
        }

        if ($feature_values_count && $feature_values_count != 0) {
            $where[] = '(f.feature_values_count + f.feature_value_ranges_count) = :feature_values_count';
            $params['feature_values_count'] = $feature_values_count;
        }

        if (count($features) != 0) {
            $join['feature_value'] = 'LEFT JOIN ' . $filter_feature_value->tableName() . ' f_fv ON f_fv.filter_id = f.id';
            $join['feature_value_range'] = 'LEFT JOIN ' . $filter_feature_value_range->tableName() . ' f_fvr ON f_fvr.filter_id = f.id';

            $where[] = '(f_fv.feature_id IN (:feature_ids) OR f_fvr.feature_id IN (:feature_ids))';
            $params['feature_ids'] = implode(',', $features);
        }

        if ($show_corrupted_filters == '1') {
            $checker = new shopSeofilterFilterFeatureValueChecker();

            $params['corrupted_filter_ids'] = $checker->getInvalidFilterIds();
            $where[] = count($params['corrupted_filter_ids']) > 0
                ? 'f.id IN (:corrupted_filter_ids)'
                : '1 = 0';
        }



        if ($sort === 'storefront') {
            $join['storefront'] = 'JOIN ' . $filter_storefront->tableName() . ' f_s ON f_s.filter_id = f.id';
            $sort = 'f_s.storefront';
        } else {
            $sort = 'f.' . $sort;
        }

        $sql = '
SELECT SQL_CALC_FOUND_ROWS `f`.*
FROM `' . $filter->tableName() . '` `f`';

        if (count($join)) {
            $sql .= PHP_EOL . implode(PHP_EOL, $join);
        }

        if (count($where)) {
            $sql .= PHP_EOL . 'WHERE ' . implode(' AND ', $where);
        }

        $sql .= PHP_EOL . 'GROUP BY `f`.`id`';
        $sql .= PHP_EOL . 'ORDER BY ' . $sort . ' ' . strtoupper($order);

        return new shopSeofilterFilterCollection($sql, $params, $offset, $limit);
    }

    /**
     * @param int $filter_id
     * @param string $storefront
     * @param int $category_id
     * @return shopSeofilterFilterPersonalCanonical|null
     */
    public function getFilterCanonical($filter_id, $storefront, $category_id)
    {
        $params = array(
            'mode_all' => shopSeofilterFilterPersonalCanonical::USE_MODE_ALL,
            'mode_listed' => shopSeofilterFilterPersonalCanonical::USE_MODE_LISTED,
            'mode_except' => shopSeofilterFilterPersonalCanonical::USE_MODE_EXCEPT,
            'enabled' => shopSeofilterFilterPersonalCanonical::ENABLED,
            'storefront' => $storefront,
            'category_id' => $category_id,
            'filter_id' => $filter_id,
        );

        $canonical = new shopSeofilterFilterPersonalCanonical();
        $canonical_storefront = new shopSeofilterFilterPersonalCanonicalStorefront();
        $canonical_category = new shopSeofilterFilterPersonalCanonicalCategory();

        $canonical_table = '`' . $canonical->tableName() . '`';
        $storefront_table = '`' . $canonical_storefront->tableName() . '`';
        $category_table = '`' . $canonical_category->tableName() . '`';

        $sql = '
SELECT r.*
FROM ' . $canonical_table . ' r
LEFT JOIN ' . $storefront_table . ' s ON s.canonical_id = r.id
LEFT JOIN ' . $category_table . ' c ON c.canonical_id = r.id
WHERE 
(
	r.storefronts_use_mode = :mode_all
	OR (r.storefronts_use_mode = :mode_listed AND s.storefront = :storefront)
	OR (r.storefronts_use_mode = :mode_except AND r.id NOT IN (
		SELECT DISTINCT r.id
		FROM ' . $canonical_table . ' r
		JOIN ' . $storefront_table . ' s ON s.canonical_id = r.id
		WHERE r.storefronts_use_mode = :mode_except AND s.storefront = :storefront
		AND r.is_enabled = :enabled
	))
)
AND
(
	r.categories_use_mode = :mode_all
	OR (r.categories_use_mode = :mode_listed AND c.category_id = :category_id)
	OR (r.categories_use_mode = :mode_except AND r.id NOT IN (
		SELECT DISTINCT r.id
		FROM ' . $canonical_table . ' r
		JOIN ' . $category_table . ' c ON c.canonical_id = r.id
		WHERE r.categories_use_mode = :mode_except AND c.category_id = :category_id
		AND r.is_enabled = :enabled
	))
)
AND r.is_enabled = :enabled AND r.filter_id = :filter_id
GROUP BY r.id
ORDER BY r.storefronts_use_mode DESC, r.categories_use_mode DESC
';

        $model = new waModel();
        $canonicals_raw = $model->query($sql, $params)->fetchAll();

        if (!$canonicals_raw) {
            return null;
        }

        $canonical_raw = array_shift($canonicals_raw);
        foreach ($canonical_raw as $meta => $template) {
            if (mb_strlen(trim($template))) {
                continue;
            }

            foreach ($canonicals_raw as $personal_rule) {
                if (mb_strlen(trim($personal_rule[$meta]))) {
                    $canonical_raw[$meta] = $personal_rule[$meta];
                    break;
                }
            }
        }

        return new shopSeofilterFilterPersonalCanonical($canonical_raw);
    }

    /**
     * @param int[] $filter_ids
     * @param string $storefront
     * @param int $category_id
     * @return shopSeofilterFilter[]
     */
    public function getFiltersByIds($filter_ids, $storefront, $category_id)
    {
        $filter_ids = array_map('intval', $filter_ids);
        $filter_ids = array_filter($filter_ids);

        if (count($filter_ids) === 0) {
            return array();
        }

        $where = array(
            'f.id IN (' . implode(',', $filter_ids) . ')'
        );

        $query_builder = new shopSeofilterFiltersQueryBuilder();
        $query_builder->setStorefront($storefront);
        $query_builder->setCategoryId($category_id);
        $query_builder->setWhere($where);

        $filters = array();

        foreach ($query_builder->build() as $row) {
            $filter_id = $row['id'];

            if (!isset(self::$filters[$filter_id])) {
                self::$filters[$filter_id] = new shopSeofilterFilter($row);
            }

            $filters[$filter_id] = self::$filters[$filter_id];
        }

        return $filters;
    }
}
