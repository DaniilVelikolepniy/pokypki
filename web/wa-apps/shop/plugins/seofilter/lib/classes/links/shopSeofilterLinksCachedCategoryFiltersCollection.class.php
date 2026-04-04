<?php

class shopSeofilterLinksCachedCategoryFiltersCollection
{
    private $model;

    private $category_id;

    public function __construct()
    {
        $this->model = new waModel();
    }

    public function setCategoryId($category_id)
    {
        $this->category_id = $category_id;

        return $this;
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
        'category_id' => $this->category_id,
        ];

        $sql = "
SELECT DISTINCT f.id, f.url
FROM shop_seofilter_catalog_cache AS cc
	JOIN shop_seofilter_filter AS f
		ON f.id = cc.filter_id
	LEFT JOIN shop_seofilter_filter_category AS fc
		ON fc.filter_id = f.id AND fc.category_id = :category_id
WHERE cc.category_id = :category_id
	AND (cc.have_any_products = 1 OR cc.have_in_stock_products = 1)
	AND f.is_enabled = 1
	AND (
		f.categories_use_mode = '{$USE_MODE_ALL}'
		OR (f.categories_use_mode = '{$USE_MODE_LISTED}' AND fc.category_id = :category_id)
		OR (f.categories_use_mode = '{$USE_MODE_EXCEPT}' AND fc.id IS NULL)
	)
";

        return $this->model->query($sql, $query_params);
    }

    private function requiredFieldsAreSet()
    {
        return $this->category_id;
    }
}
