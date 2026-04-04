<?php

class shopSeofilterProductFiltersCollection
{
    /** @var shopProduct */
    private $product;
    private $storefront;
    private $category_ids;
    private $filter_feature_values_count;
    private $filter_feature_values_count_operator;

    public function __construct($product)
    {
        if ($product instanceof shopProduct) {
            $this->product = $product;
        } elseif (is_array($product) && array_key_exists('id', $product) && $product['id'] > 0) {
            $this->product = new shopProduct($product['id']);
        } elseif (wa_is_int($product) && $product > 0) {
            $this->product = new shopProduct($product);
        } else {
            $this->product = null;
        }
    }

    /**
     * @return shopSeofilterFilter[][]
     */
    public function getCategoryFilters()
    {
        if ($this->product === null) {
            return array();
        }

        return $this->getProductCategoryFilters();
    }

    /**
     * @param string $storefront
     * @return shopSeofilterProductFiltersCollection
     */
    public function setStorefront($storefront)
    {
        $this->storefront = $storefront;

        return $this;
    }

    /**
     * @param int[] $category_ids
     * @return shopSeofilterProductFiltersCollection
     */
    public function setCategories($category_ids)
    {
        foreach ($category_ids as $category_id) {
            $this->category_ids[$category_id] = $category_id;
        }

        return $this;
    }

    /**
     * @param int $filter_feature_values_count
     * @param string $operator
     * @return shopSeofilterProductFiltersCollection
     */
    public function filterFilterFeatureValuesCount($filter_feature_values_count, $operator = '=')
    {
        $this->filter_feature_values_count = $filter_feature_values_count;
        $this->filter_feature_values_count_operator = $operator;

        return $this;
    }

    private function getProductCategoryIds()
    {
        $model = new shopCategoryProductsModel();
        $sql = "SELECT c.id FROM shop_category_products cp JOIN shop_category c ON cp.category_id = c.id
        WHERE cp.product_id = i:id ORDER BY c.left_key";

        $data = $model->query($sql, array('id' => $this->product->id))->fetchAll('id');

        if (is_array($this->category_ids)) {
            $ids = array();

            foreach ($this->category_ids as $category_id) {
                if (array_key_exists($category_id, $data)) {
                    $ids[$category_id] = $category_id;
                }
            }

            $ids_to_check = array_keys($ids);
        } else {
            $ids_to_check = array_keys($data);
        }

        $ids = array();
        foreach ($ids_to_check as $id) {
            $ids[$id] = $id;
        }

        $parents_sql = '
SELECT c2.id
FROM shop_category c1, shop_category c2
WHERE c1.id IN (s:ids)
	AND c2.`status` = \'1\'
	AND c2.include_sub_categories = \'1\'
	AND c2.left_key < c1.left_key
	AND c2.right_key > c1.right_key
';

        while (count($ids_to_check)) {
            $query_params = array('ids' => $ids_to_check);
            $ids_to_check = array();

            foreach ($model->query($parents_sql, $query_params) as $row) {
                $id = $row['id'];

                $ids_to_check[] = $id;

                $ids[$id] = $id;
            }
        }

        return $ids;
    }

    private function getProductCategoryFilters()
    {
        $query_params = array(
            'product_id' => $this->product->id,
        );

        $feature_values_count = $this->filter_feature_values_count;
        $operator = $this->filter_feature_values_count_operator;

        $where_part = '';
        if (
            wa_is_int($feature_values_count) && $feature_values_count > 0
            && in_array($operator, array('=', '<', '>', '<=', '>=', '!=', '<>'))
        ) {
            $where_part = "AND f.feature_values_count {$operator} :c";
            $query_params['c'] = $feature_values_count;
        }

        $sql = "
SELECT f.id
FROM shop_seofilter_filter AS f
	JOIN shop_seofilter_filter_feature_value AS ffv
		ON ffv.filter_id = f.id
	JOIN shop_product_features AS pf
		ON pf.product_id = :product_id AND pf.feature_id = ffv.feature_id AND pf.feature_value_id = ffv.value_id
WHERE f.is_enabled = 1 {$where_part}
GROUP BY f.id, f.feature_values_count
HAVING COUNT(DISTINCT ffv.id) = f.feature_values_count
";

        $model = new waModel();

        $filter_ids = array();
        foreach ($model->query($sql, $query_params) as $row) {
            $filter_ids[] = $row['id'];
        }

        if (count($filter_ids) === 0) {
            return array();
        }

        $storage = new shopSeofilterFiltersFrontendStorage();

        $category_filters = array();
        foreach ($this->getProductCategoryIds() as $category_id) {
            $category_filters[$category_id] = array();
            foreach ($storage->getFiltersByIds($filter_ids, $this->storefront, $category_id) as $filter) {
                $category_filters[$category_id][$filter->id] = $filter;
            }
        }

        return $category_filters;
    }
}
