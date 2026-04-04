<?php

class shopSeofilterCachedFiltersCollection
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
     * @throws shopSeofilterUnfinishedCachedFiltersCollection
     */
    public function createIterator()
    {
        $last_row = null;

        while (true) {
            $has_result = false;
            foreach ($this->buildQuery($last_row) as $row) {
                $has_result = true;
                yield shopSeofilterCachedCategoryFilter::createByRow([
                    'id' => $row['filter_id'],
                    'url' => $row['url'],
                    'category_id' => $row['category_id']
                ]);
                $last_row = $row;
            }

            if (!$has_result) {
                break;
            }
        }
    }

    /**
     * @return waDbResultSelect
     * @throws shopSeofilterUnfinishedCachedFiltersCollection
     */
    private function buildQuery($last_row = null)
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

        if ($last_row === null) {
            $query_params['last_product_types_hash'] = '';
            $query_params['last_category_id'] = -1;
            $query_params['last_filter_id'] = -1;
        } else {
            $query_params['last_product_types_hash'] = $last_row['product_types_hash'];
            $query_params['last_category_id'] = $last_row['category_id'];
            $query_params['last_filter_id'] = $last_row['filter_id'];
        }

        $stock_condition = $this->is_show_out_of_stock
            ? 'cc.have_any_products = 1'
            : 'cc.have_in_stock_products = 1';

        $sql = "
SELECT cc.product_types_hash, cc.category_id, cc.filter_id, f.url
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
    AND (
        cc.product_types_hash > :last_product_types_hash
        OR (cc.product_types_hash = :last_product_types_hash AND cc.category_id > :last_category_id)
        OR (cc.product_types_hash = :last_product_types_hash AND cc.category_id = :last_category_id AND cc.filter_id > :last_filter_id)
    )
ORDER BY cc.product_types_hash, cc.category_id, cc.filter_id
LIMIT 10000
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
