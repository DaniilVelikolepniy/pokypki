<?php

class shopSeofilterCachedCategoryFiltersCollection
{
    private $model;

    private $storefront;
    private $product_types_hash;
    private $category_id;
    private $is_show_out_of_stock;
    /** @var shopSeofilterFilter|null */
    private $current_filter;
    private $filter_id;
    private $feature_values_count;
    private $feature_value_ranges_count;
    private $ignore_range_filters = false;

    public function __construct()
    {
        $this->model = new waModel();
    }

    public function setStorefront($storefront)
    {
        $this->storefront = $storefront;

        return $this;
    }

    public function setProductTypesHash($product_types_hash)
    {
        $this->product_types_hash = $product_types_hash;

        return $this;
    }

    public function setCategoryId($category_id)
    {
        $this->category_id = $category_id;

        return $this;
    }

    public function setShownOutOfStock($is_show_out_of_stock)
    {
        $this->is_show_out_of_stock = !!$is_show_out_of_stock;

        return $this;
    }

    public function setCurrentFiltration(shopSeofilterFilter $current_filter)
    {
        $this->current_filter = $current_filter;

        return $this;
    }

    public function setFilterId($filter_id)
    {
        $this->filter_id = $filter_id;

        return $this;
    }

    public function setFeatureValuesCount($feature_values_count)
    {
        $this->feature_values_count = $feature_values_count;

        return $this;
    }

    public function setFeatureValueRangesCount($feature_value_ranges_count)
    {
        $this->feature_value_ranges_count = $feature_value_ranges_count;

        return $this;
    }

    public function ignoreRangeFilters()
    {
        $this->ignore_range_filters = true;

        return $this;
    }

    /**
     * @return shopSeofilterCachedExtendedFilter|null
     * @throws shopSeofilterUnfinishedCachedCategoryFiltersCollection
     */
    public function getFirst()
    {
        $row = $this->buildQuery()->fetchAssoc();

        return $row
            ? shopSeofilterCachedExtendedFilter::createByRow($row)
            : null;
    }

    /**
     * @return shopSeofilterCachedExtendedFiltersIterator
     * @throws shopSeofilterUnfinishedCachedCategoryFiltersCollection
     */
    public function createIterator()
    {
        return new shopSeofilterCachedExtendedFiltersIterator($this->buildQuery());
    }

    /**
     * @return waDbResultSelect
     * @throws shopSeofilterUnfinishedCachedCategoryFiltersCollection
     */
    private function buildQuery()
    {
        if (!$this->requiredFieldsAreSet()) {
            throw new shopSeofilterUnfinishedCachedCategoryFiltersCollection();
        }

        $USE_MODE_ALL = shopSeofilterFilter::USE_MODE_ALL;
        $USE_MODE_LISTED = shopSeofilterFilter::USE_MODE_LISTED;
        $USE_MODE_EXCEPT = shopSeofilterFilter::USE_MODE_EXCEPT;
        $query_params = [
            'types_hash' => $this->product_types_hash,
            'category_id' => $this->category_id,
            'storefront' => $this->storefront,
        ];

        $stock_condition = $this->is_show_out_of_stock
            ? 'cc.have_any_products = 1'
            : 'cc.have_in_stock_products = 1';

        $extra_joins = [];
        $filter_value_join_conditions = ['ff.filter_id = f.id'];

        $feature_values_count_condition = '';
        $range_feature_values_count_condition = '';
        if ($this->current_filter) {
            $join_index = 1;
            foreach ($this->current_filter->featureValues as $feature_value) {
                $alias = "ff{$join_index}";
                $extra_joins[] = "
	JOIN shop_seofilter_filter_feature_value AS {$alias}
		ON {$alias}.filter_id = f.id AND {$alias}.feature_id = {$feature_value->feature_id} AND {$alias}.value_id = {$feature_value->value_id}
";

                $filter_value_join_conditions[] = "ff.id != {$alias}.id";

                $join_index++;
            }

            $feature_values_count_condition = 'AND f.feature_values_count = :feature_values_count';
            $range_feature_values_count_condition = 'AND f.feature_value_ranges_count = :feature_value_ranges_count';
            $query_params['feature_values_count'] = $this->current_filter->feature_values_count + 1;
            $query_params['feature_value_ranges_count'] = $this->current_filter->feature_value_ranges_count;
        } else {
            if (is_int($this->feature_values_count)) {
                $feature_values_count_condition = 'AND f.feature_values_count = :feature_values_count';
                $query_params['feature_values_count'] = $this->feature_values_count;
            }

            if (is_int($this->feature_value_ranges_count)) {
                $range_feature_values_count_condition = 'AND f.feature_value_ranges_count = :feature_value_ranges_count';
                $query_params['feature_value_ranges_count'] = $this->feature_value_ranges_count;
            }
        }

        $specific_filter_condition = '';
        if ($this->filter_id) {
            $specific_filter_condition = 'AND f.id = :f_id';

            $query_params['f_id'] = $this->filter_id;
        }

        $filter_value_join_condition_expression = implode(' AND ', $filter_value_join_conditions);
        $extra_joins_expression = implode("\n", $extra_joins);

        $feature_value_join = '';
        if ($this->ignore_range_filters) {
            $select = 'DISTINCT f.id, f.url, ff.feature_id, ff.value_id';
            $feature_value_join = "	JOIN shop_seofilter_filter_feature_value AS ff
		ON {$filter_value_join_condition_expression}";
        } else {
            $select = 'DISTINCT f.id, f.url';
        }

        $sql = "
SELECT {$select}
FROM shop_seofilter_catalog_cache AS cc
	JOIN shop_seofilter_filter AS f
		ON f.id = cc.filter_id
{$extra_joins_expression}
{$feature_value_join}
	LEFT JOIN shop_seofilter_filter_category AS fc
		ON fc.filter_id = f.id AND fc.category_id = :category_id
	LEFT JOIN shop_seofilter_filter_storefront AS fs
		ON fs.filter_id = f.id AND fs.storefront = :storefront
WHERE cc.product_types_hash = :types_hash
	{$specific_filter_condition}
	AND cc.category_id = :category_id
	AND {$stock_condition}
	{$feature_values_count_condition}
	{$range_feature_values_count_condition}
	AND f.is_enabled = 1
	AND (
		f.categories_use_mode = '{$USE_MODE_ALL}'
		OR (f.categories_use_mode = '{$USE_MODE_LISTED}' AND fc.category_id = :category_id)
		OR (f.categories_use_mode = '{$USE_MODE_EXCEPT}' AND fc.id IS NULL)
	)
	AND (
		f.storefronts_use_mode = '{$USE_MODE_ALL}'
		OR (f.storefronts_use_mode = '{$USE_MODE_LISTED}' AND fs.storefront = :storefront)
		OR (f.storefronts_use_mode = '{$USE_MODE_EXCEPT}' AND fs.id IS NULL)
	)
";

        return $this->model->query($sql, $query_params);
    }

    private function requiredFieldsAreSet()
    {
        return $this->category_id
            && $this->storefront
            && is_string($this->product_types_hash)
            && is_bool($this->is_show_out_of_stock);
    }
}
