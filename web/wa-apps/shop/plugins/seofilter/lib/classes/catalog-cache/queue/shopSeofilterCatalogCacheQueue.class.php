<?php

class shopSeofilterCatalogCacheQueue
{
    const PARAM_IS_STARTED = 'is_started';
    const PARAM_IS_FINISHED = 'is_finished';

    const DEFAULT_CHUNK_SIZE = 500;
    const PUSH_THRESHOLD = 250;

    private $product_type_ids;
    private $product_types_hash;
    private $category_id;

    private $cache_queue_model;
    private $cache_queue_param_model;
    private $filter_feature_value_model;
    private $filter_feature_value_range_model;
    /** @var shopConfig */
    private $shop_config;
    private $currency_model;

    public function __construct($product_type_ids, $category_id)
    {
        $this->product_type_ids = $product_type_ids;
        $this->product_types_hash = shopSeofilterCatalogCacheHelper::productTypesHash($product_type_ids);
        $this->category_id = $category_id;

        $this->cache_queue_model = new shopSeofilterCatalogCacheQueueModel();
        $this->cache_queue_param_model = new shopSeofilterCatalogCacheQueueParamModel();
        $this->filter_feature_value_model = new shopSeofilterFilterFeatureValueModel();
        $this->filter_feature_value_range_model = new shopSeofilterFilterFeatureValueRangeModel();
        $this->shop_config = wa('shop')->getConfig();
        $this->currency_model = new shopCurrencyModel();
    }

    /**
     * @param int $chunk_size
     * @return shopSeofilterCatalogCacheQueueItem[]
     */
    public function fetchTopChunk($chunk_size = self::DEFAULT_CHUNK_SIZE)
    {
        $filter_ids = $this->fetchTopChunkFilterIds($chunk_size);
        if (count($filter_ids) === 0) {
            $this->storeParamValue(self::PARAM_IS_FINISHED, '1');

            return [];
        }


        $filter_feature_value_rows = $this->filter_feature_value_model
            ->select('filter_id,feature_id,value_id')
            ->where('filter_id IN (:ids)', ['ids' => $filter_ids])
            ->fetchAll('filter_id', 2);


        $filter_range_feature_value_rows = $this->filter_feature_value_range_model
            ->select('filter_id,feature_id,type,unit,begin,end')
            ->where('filter_id IN (:ids)', ['ids' => $filter_ids])
            ->fetchAll('filter_id', 2);


        $queue_items = [];

        foreach ($filter_ids as $filter_id) {
            $queue_items[$filter_id] = new shopSeofilterCatalogCacheQueueItem(
                $filter_id,
                $this->compactFeatureValueRows(ifset($filter_feature_value_rows, $filter_id, [])),
                $this->compactRangeFeatureValueRows(ifset($filter_range_feature_value_rows, $filter_id, []))
            );
        }

        return $queue_items;
    }

    /**
     * @param int $chunk_size
     * @return int[]
     */
    private function fetchTopChunkFilterIds($chunk_size)
    {
        $feature_values_counts = $this->getFeatureValuesCounts();

        $filter_ids = [];

        while (count($filter_ids) === 0 && count($feature_values_counts) > 0) {
            $current_feature_values_count = $feature_values_counts[0];

            $cache_rows = $this->queueTopQueryBuilder()
                ->where('feature_values_count = :c', ['c' => $current_feature_values_count])
                ->limit($chunk_size)
                ->query();

            foreach ($cache_rows as $row) {
                $filter_ids[] = $row['filter_id'];
            }

            if (count($filter_ids) === 0) {
                array_shift($feature_values_counts);
            }
        }

        return $filter_ids;
    }

    private function getFeatureValuesCounts()
    {
        static $feature_values_counts = null;

        if ($feature_values_counts === null) {
            $feature_values_counts = [];

            $_tmp = $this->cache_queue_model
                ->select('DISTINCT feature_values_count')
                ->query();

            foreach ($_tmp as $row) {
                $feature_values_counts[] = intval($row['feature_values_count']);
            }

            sort($feature_values_counts);
        }

        return $feature_values_counts;
    }

    private function compactFeatureValueRows($feature_value_rows)
    {
        $feature_values = [];

        foreach ($feature_value_rows as $row) {
            $feature_id = $row['feature_id'];
            $value_id = $row['value_id'];
            if (!array_key_exists($feature_id, $feature_values)) {
                $feature_values[$feature_id] = [];
            }

            $feature_values[$feature_id][$value_id] = $value_id;
        }

        return $feature_values;
    }

    private function compactRangeFeatureValueRows($range_feature_value_rows)
    {
        $default_currency = $this->shop_config->getCurrency();
        $range_feature_values = [];

        foreach ($range_feature_value_rows as $row) {
            $feature_id = $row['feature_id'];
            $type = $row['type'];
            $unit = $row['unit'];
            $begin = $row['begin'];
            $end = $row['end'];

            if ($type === shopSeofilterFilter::TYPE_PRICE) {
                if ($begin !== null) {
                    $price_min = $this->currency_model->convert($begin, $unit, $default_currency);
                    $range_feature_values['price_min'] = $price_min;
                }

                if ($end !== null) {
                    $price_max = $this->currency_model->convert($end, $unit, $default_currency);
                    $range_feature_values['price_max'] = $price_max;
                }
            } else {
                if ($unit || $begin !== null || $end !== null) {
                    $range_feature_values[$feature_id] = [];

                    if ($unit) {
                        $range_feature_values[$feature_id]['unit'] = $unit;
                    }

                    if ($begin !== null) {
                        $range_feature_values[$feature_id]['min'] = $begin;
                    }
                    if ($end !== null) {
                        $range_feature_values[$feature_id]['max'] = $end;
                    }
                }
            }
        }

        return $range_feature_values;
    }

    /**
     * @param shopSeofilterCatalogCacheQueueItem[] $items
     * @throws shopSeofilterFailedQueueItemDeletion
     */
    public function deleteChunk($items)
    {
        if (count($items) === 0) {
            return;
        }

        $filter_ids = [];
        $feature_values_counts = [];
        foreach ($items as $item) {
            $filter_ids[] = $item->getFilterId();
            $count = $item->getFeatureValuesCount();
            $feature_values_counts[$count] = $count;
        }

        $deletion_params = [
            'feature_values_count' => array_values($feature_values_counts),
            'product_types_hash' => $this->product_types_hash,
            'category_id' => $this->category_id,
            'filter_id' => $filter_ids,
        ];
        $success = $this->cache_queue_model->deleteByField($deletion_params);

        if (!$success) {
            throw new shopSeofilterFailedQueueItemDeletion();
        }
    }

    /**
     * @param shopSeofilterCatalogCacheQueuePushedItem[] $items
     */
    public function pushChunk($items)
    {
        if (count($items) === 0) {
            return;
        }

        $rows = [];

        foreach ($items as $item) {
            $rows[] = [
                'product_types_hash' => $this->product_types_hash,
                'category_id' => $this->category_id,
                'filter_id' => $item->getFilterId(),
                'feature_values_count' => $item->getFeatureValuesCount(),
                'range_feature_values_count' => $item->getRangeFeatureValuesCount(),
            ];

            if (count($rows) >= self::PUSH_THRESHOLD) {
                $this->cache_queue_model->multipleInsert($rows);

                $rows = [];
            }
        }

        if (count($rows) > 0) {
            $this->cache_queue_model->multipleInsert($rows);
        }
    }

    private function queueTopQueryBuilder()
    {
        return $this->cache_queue_model
            ->select('filter_id, range_feature_values_count')
            ->where('product_types_hash = :hash', ['hash' => $this->product_types_hash])
            ->where('category_id = :category_id', ['category_id' => $this->category_id])
            ->order('range_feature_values_count');
    }

    public function getProductTypeIds()
    {
        return $this->product_type_ids;
    }

    public function getProductTypesHash()
    {
        return $this->product_types_hash;
    }

    public function getCategoryId()
    {
        return $this->category_id;
    }

    public function deleteAll()
    {
        $deletion_params = [
            'product_types_hash' => $this->product_types_hash,
            'category_id' => $this->category_id,
        ];

        $success = $this->cache_queue_model->deleteByField($deletion_params);

        $this->storeParamValue(self::PARAM_IS_STARTED, '1');
        $this->storeParamValue(self::PARAM_IS_FINISHED, '1');

        return $success;
    }

    public function isStarted()
    {
        $value = $this->fetchParamValue(self::PARAM_IS_STARTED);

        return $value == '1';
    }

    public function isFinished()
    {
        $value = $this->fetchParamValue(self::PARAM_IS_FINISHED);

        return !is_string($value) || $value == '1';
    }

    public function markAsNew()
    {
        $this->storeParamValue(self::PARAM_IS_STARTED, '0');
        $this->storeParamValue(self::PARAM_IS_FINISHED, '0');
    }

    public function markAsStarted()
    {
        $this->storeParamValue(self::PARAM_IS_STARTED, '1');
    }

    private function fetchParamValue($param_name)
    {
        return $this->cache_queue_param_model
            ->select('value')
            ->where('product_types_hash = :product_types_hash', ['product_types_hash' => $this->product_types_hash])
            ->where('category_id = :category_id', ['category_id' => $this->category_id])
            ->where('name = :name', ['name' => $param_name])
            ->fetchField();
    }

    private function storeParamValue($name, $value)
    {
        $this->cache_queue_param_model->insert([
            'product_types_hash' => $this->product_types_hash,
            'category_id' => $this->category_id,
            'name' => $name,
            'value' => $value,
        ], waModel::INSERT_ON_DUPLICATE_KEY_UPDATE);
    }
}
