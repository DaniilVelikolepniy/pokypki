<?php

class shopSeofilterCachedSitemapFiltersCollection
{
    private $model;

    private $product_types_hash;
    private $storefront;
    private $is_show_out_of_stock;

    public function __construct()
    {
        $this->model = new waModel();
    }

    public function setProductTypesHash($product_types_hash)
    {
        $this->product_types_hash = $product_types_hash;

        return $this;
    }

    public function setStorefront($storefront)
    {
        $this->storefront = $storefront;

        return $this;
    }

    public function setIsShowOutOfStock($is_show_out_of_stock)
    {
        $this->is_show_out_of_stock = $is_show_out_of_stock;

        return $this;
    }

    /**
     * @return shopSeofilterCachedSitemapFiltersIterator
     * @throws shopSeofilterUnfinishedCachedFiltersCollection
     */
    public function createIterator()
    {
        return new shopSeofilterCachedSitemapFiltersIterator($this->buildQuery());
    }

    /**
     * @return waDbResultSelect
     * @throws shopSeofilterUnfinishedCachedFiltersCollection
     */
    private function buildQuery()
    {
        if (!$this->requiredFieldsAreSet()) {
            throw new shopSeofilterUnfinishedCachedFiltersCollection();
        }

        $query_params = [
            'mode_all' => shopSeofilterFilter::USE_MODE_ALL,
            'mode_listed' => shopSeofilterFilter::USE_MODE_LISTED,
            'mode_except' => shopSeofilterFilter::USE_MODE_EXCEPT,
            'types_hash' => $this->product_types_hash,
            'storefront' => $this->storefront,
        ];

        $stock_condition = $this->is_show_out_of_stock
            ? 'cc.have_any_products = 1'
            : 'cc.have_in_stock_products = 1';

        $sql = "
SELECT f.id, f.seo_name, f.url, cc.category_id
FROM shop_seofilter_catalog_cache AS cc
	JOIN shop_seofilter_filter AS f
		ON f.id = cc.filter_id
	LEFT JOIN shop_seofilter_filter_category AS fc
		ON fc.filter_id = f.id AND fc.category_id = cc.category_id
	LEFT JOIN shop_seofilter_filter_storefront AS fs
		ON fs.filter_id = f.id AND fs.storefront = :storefront
WHERE cc.product_types_hash = :types_hash
	AND {$stock_condition}
	AND f.is_enabled = 1
	AND (
		f.categories_use_mode = 'ALL'
		OR (f.categories_use_mode = 'LISTED' AND fc.category_id = cc.category_id)
		OR (f.categories_use_mode = 'EXCEPT' AND fc.id IS NULL)
	)
	AND (
		f.storefronts_use_mode = 'ALL'
		OR (f.storefronts_use_mode = 'LISTED' AND fs.storefront = :storefront)
		OR (f.storefronts_use_mode = 'EXCEPT' AND fs.id IS NULL)
	)
";

        return $this->model->query($sql, $query_params);
    }

    private function requiredFieldsAreSet()
    {
        return $this->storefront
            && is_string($this->product_types_hash)
            && is_bool($this->is_show_out_of_stock);
    }
}
