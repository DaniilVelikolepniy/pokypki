<?php

class shopSeofilterFiltersQueryBuilder
{
    private static $model;

    private $select = 'f.*';
    private $storefront;
    private $category_id;
    private $where;
    private $filter_url;
    private $features_values_hash;
    private $feature_values_count;
    private $range_feature_values_count;
    private $sort;
    private $order;

    public function setSelect($select)
    {
        $this->select = $select;

        return $this;
    }

    public function setStorefront($storefront)
    {
        $this->storefront = $storefront;

        return $this;
    }

    public function setCategoryId($category_id)
    {
        $this->category_id = $category_id;

        return $this;
    }

    public function setWhere($where)
    {
        $this->where = $where;

        return $this;
    }

    public function setFilterUrl($filter_url)
    {
        $this->filter_url = $filter_url;

        return $this;
    }

    public function setFeaturesValuesHash($features_values_hash)
    {
        $this->features_values_hash = $features_values_hash;

        return $this;
    }

    public function setFeatureValuesCount($feature_values_count)
    {
        $this->feature_values_count = $feature_values_count;

        return $this;
    }

    public function setRangeFeatureValuesCount($range_feature_values_count)
    {
        $this->range_feature_values_count = $range_feature_values_count;

        return $this;
    }

    public function setSort($sort, $order = 'ASC')
    {
        $this->sort = $sort;
        $this->order = strtoupper($order) === 'DESC'
            ? 'DESC'
            : 'ASC';
    }

    /**
     * @return waDbResultSelect
     */
    public function build()
    {
        $query_params = [
            'mode_all' => shopSeofilterFilter::USE_MODE_ALL,
            'mode_listed' => shopSeofilterFilter::USE_MODE_LISTED,
            'mode_except' => shopSeofilterFilter::USE_MODE_EXCEPT,
            'enabled' => shopSeofilterFilter::ENABLED,
        ];

        $join_statement = $this->buildJoinStatement();
        list($where_statement, $query_params) = $this->buildWhereStatement($query_params);
        $order_by_statement = $this->buildOrderStatement();

        $sql = "
SELECT {$this->select}
FROM shop_seofilter_filter f
{$join_statement}
WHERE {$where_statement}
GROUP BY f.id
{$order_by_statement}
";

        return self::getModel()->query($sql, $query_params);
    }

    private function buildJoinStatement()
    {
        $join_parts = [];

        if (isset($this->storefront)) {
            $join_parts[] = '	LEFT JOIN shop_seofilter_filter_storefront s ON s.filter_id = f.id';
        }

        if (isset($this->category_id)) {
            $join_parts[] = '	LEFT JOIN shop_seofilter_filter_category c ON c.filter_id = f.id';
        }

        return implode("\n", $join_parts);
    }

    private function buildWhereStatement($query_params)
    {
        $where = is_array($this->where)
            ? $this->where
            : [];

        if (isset($this->storefront)) {
            $where[] = '
(
	f.storefronts_use_mode = :mode_all
	OR (f.storefronts_use_mode = :mode_listed AND s.storefront = :storefront)
	OR (f.storefronts_use_mode = :mode_except AND f.id NOT IN (
		SELECT DISTINCT f.id
		FROM shop_seofilter_filter f
		JOIN shop_seofilter_filter_storefront s ON s.filter_id = f.id
		WHERE f.storefronts_use_mode = :mode_except AND s.storefront = :storefront
		AND f.is_enabled = :enabled
	))
)
';

            $query_params['storefront'] = $this->storefront;
        }

        if (isset($this->category_id)) {
            $where[] = '
(
	f.categories_use_mode = :mode_all
	OR (f.categories_use_mode = :mode_listed AND c.category_id = :category_id)
	OR (f.categories_use_mode = :mode_except AND f.id NOT IN (
		SELECT DISTINCT f.id
		FROM shop_seofilter_filter f
		JOIN shop_seofilter_filter_category c ON c.filter_id = f.id
		WHERE f.categories_use_mode = :mode_except AND c.category_id = :category_id
		AND f.is_enabled = :enabled
	))
)
';

            $query_params['category_id'] = $this->category_id;
        }

        $where[] = 'f.is_enabled = :enabled';

        if (isset($this->filter_url)) {
            $where[] = 'f.url = LOWER(:url)';
            $query_params['url'] = $this->filter_url;
        }

        if (isset($this->features_values_hash)) {
            $where[] = 'f.feature_value_hash = :hash';
            $query_params['hash'] = $this->features_values_hash;
        }

        if (isset($this->feature_values_count)) {
            $where[] = 'f.feature_values_count = :feature_values_count';
            $query_params['feature_values_count'] = $this->feature_values_count;
        }

        if (isset($this->range_feature_values_count)) {
            $where[] = 'f.feature_value_ranges_count = :feature_value_ranges_count';
            $query_params['feature_value_ranges_count'] = $this->range_feature_values_count;
        }

        $where_statement = implode(' AND ', $where);

        return [$where_statement, $query_params];
    }

    private function buildOrderStatement()
    {
        return isset($this->sort)
            ? "ORDER BY {$this->sort} {$this->order}"
            : '';
    }

    /**
     * @return waModel
     */
    private static function getModel()
    {
        if (!isset(self::$model)) {
            self::$model = new waModel();
        }

        return self::$model;
    }
}
