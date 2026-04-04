<?php

class shopSeofilterWaCatalogStockCalculator
{
    const KEYS_LIMIT = 3;

    private static $any_keys_queue_to_delete = [];
    private static $in_stock_keys_queue_to_delete = [];
    private static $cached_feature_value_ids_any = [];
    private static $cached_feature_value_ids_in_stock = [];

    private $product_type_ids;
    private $category_id;

    private $wa_params_isolation;

    public function __construct($product_type_ids, $category_id)
    {
        $this->product_type_ids = $product_type_ids;
        $this->category_id = $category_id;

        $this->wa_params_isolation = new shopSeofilterWaParamsIsolation();
    }

    /**
     * @param array $filter_params
     * @return shopSeofilterDefinedStock
     */
    public function calculate($filter_params)
    {
        $calculateStock = function () use ($filter_params) {
            return $this->calculateStockByFilterParams($filter_params);
        };

        return $this->wa_params_isolation->run($calculateStock);
    }

    /**
     * @param array $filter_params
     * @return shopSeofilterDefinedStock
     */
    private function calculateStockByFilterParams($filter_params)
    {
        $settings = shopSeofilterBasicSettingsModel::getSettings();
        if ($settings->consider_category_filters) {
            $validator = new shopSeofilterFilterFeaturesValidator();

            if (!$validator->validateCategoryParams($this->category_id, $filter_params)) {
                return shopSeofilterDefinedStock::make(false, false);
            }
        }

        if ($this->isSingleFeatureValueFilter($filter_params)) {
            list($feature_code, $value_id) = $this->extractSingleFeatureCodeAndValue($filter_params);

            return $this->calculateStockBySingleValueFilter($feature_code, $value_id);
        } else {
            return $this->calculateStockByMultipleValuesFilter($filter_params);
        }
    }

    private function extractSingleFeatureCodeAndValue($filter_params)
    {
        $_tmp = array_keys($filter_params);
        $feature_code = array_pop($_tmp);

        if (is_array($filter_params[$feature_code])) {
            $value_id = reset($filter_params[$feature_code]);
        } else {
            $value_id = $filter_params[$feature_code];
        }

        return [$feature_code, $value_id];
    }

    private function isSingleFeatureValueFilter(array $filter_params)
    {
        $is_price_filter = isset($filter_params['price_min']) || isset($filter_params['price_max']);
        if (count($filter_params) !== 1 || $is_price_filter) {
            return false;
        }

        $values = reset($filter_params);

        if (!is_array($values)) {
            return true;
        }

        $is_range_value = isset($values['unit'])
            || isset($values['min'])
            || isset($values['max']);

        return !$is_range_value && count($values) === 1;
    }

    /**
     * @param array $filter_params
     * @return shopSeofilterDefinedStock
     */
    private function calculateStockByMultipleValuesFilter($filter_params)
    {
        $collection = $this->buildAnyProductsCollection();
        $collection->filters($filter_params);

        $have_any_products = $collection->count() > 0;

        if ($have_any_products) {
            $collection = $this->buildInStockProductsCollection();
            $collection->filters($filter_params);

            $have_in_stock_products = $collection->count() > 0;
        } else {
            $have_in_stock_products = false;
        }

        return shopSeofilterDefinedStock::make($have_in_stock_products, $have_any_products);
    }

    /**
     * @param string $feature_code
     * @param int $value_id
     * @return shopSeofilterDefinedStock
     * @throws Exception
     */
    private function calculateStockBySingleValueFilter($feature_code, $value_id)
    {
        $feature = shopSeofilterFilterFeatureValuesHelper::getFeatureByCode($feature_code);
        if (!$feature) {
            throw new Exception();
        }

        $feature_id = $feature->id;

        $feature_value_ids = $this->getAnyProductsFeatureValuesIds();

        $have_any_products = array_key_exists($feature_id, $feature_value_ids) && is_array($feature_value_ids[$feature_id])
            && in_array($value_id, $feature_value_ids[$feature_id]);

        if ($have_any_products) {
            $feature_value_ids = $this->getInStockProductsFeatureValuesIds();

            $have_in_stock_products = array_key_exists($feature_id, $feature_value_ids) && is_array($feature_value_ids[$feature_id])
                && in_array($value_id, $feature_value_ids[$feature_id]);
        } else {
            $have_in_stock_products = false;
        }

        return shopSeofilterDefinedStock::make($have_in_stock_products, $have_any_products);
    }

    private function getAnyProductsFeatureValuesIds()
    {
        return $this->calculateAndCacheProductsFeatureValuesIds(
            self::$cached_feature_value_ids_any,
            self::$any_keys_queue_to_delete,
            [$this, 'buildAnyProductsCollection']
        );
    }

    private function getInStockProductsFeatureValuesIds()
    {
        return $this->calculateAndCacheProductsFeatureValuesIds(
            self::$cached_feature_value_ids_in_stock,
            self::$in_stock_keys_queue_to_delete,
            [$this, 'buildInStockProductsCollection']
        );
    }

    private function calculateAndCacheProductsFeatureValuesIds(&$cache_by_key, &$keys_to_delete_queue, callable $createCollection)
    {
        $key = shopSeofilterCatalogCacheHelper::productTypesHash($this->product_type_ids) . $this->category_id;

        if (!array_key_exists($key, $cache_by_key)) {
            if (count($keys_to_delete_queue) > self::KEYS_LIMIT - 1) {
                $first_to_delete = array_shift($keys_to_delete_queue);
                unset($cache_by_key[$first_to_delete]);
            }

            /** @var shopProductsCollection $collection */
            $collection = $createCollection();

            $cache_by_key[$key] = $collection->getFeatureValueIds();
            $keys_to_delete_queue[] = $key;
        }

        $feature_value_ids = &$cache_by_key[$key];

        return $feature_value_ids;
    }

    private function buildAnyProductsCollection()
    {
        if (count($this->product_type_ids) > 0) {
            waRequest::setParam('type_id', $this->product_type_ids);
        } else {
            waRequest::setParam('type_id', '0');
        }
        waRequest::setParam('drop_out_of_stock', 0);

        $options = [
            'frontend' => true,
            'filters' => false,
        ];

        return new shopProductsCollection("category/{$this->category_id}", $options);
    }

    private function buildInStockProductsCollection()
    {
        if (count($this->product_type_ids) > 0) {
            waRequest::setParam('type_id', $this->product_type_ids);
        } else {
            waRequest::setParam('type_id', '0');
        }
        waRequest::setParam('drop_out_of_stock', 2);

        $options = [
            'frontend' => true,
            'filters' => false,
        ];

        return new shopProductsCollection("category/{$this->category_id}", $options);
    }
}
