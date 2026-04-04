<?php

class shopSeofilterCatalogCacheGenerator
{
    private $cache_queue;
    private $cache_repository;
    private $filter_model;

    /** @var shopSeofilterStock[] */
    private $intermediate_stock_cache;
    private $filter_ids_by_hash;
    private $catalog_stock_calculator;

    /**
     * @param shopSeofilterCatalogCacheQueue $cache_queue
     */
    public function __construct(shopSeofilterCatalogCacheQueue $cache_queue)
    {
        $this->intermediate_stock_cache = [];
        $this->filter_ids_by_hash = [];

        $this->cache_queue = $cache_queue;
        $this->cache_repository = new shopSeofilterCatalogCacheRepository();
        $this->filter_model = new shopSeofilterFilterModel();
        $this->catalog_stock_calculator = new shopSeofilterWaCatalogStockCalculator(
            $cache_queue->getProductTypeIds(),
            $cache_queue->getCategoryId()
        );
    }

    /**
     * @throws shopSeofilterFailedQueueItemDeletion
     */
    public function generateAll()
    {
        while (!$this->isFinished()) {
            $this->step();
        }
    }

    /**
     * @throws shopSeofilterFailedQueueItemDeletion
     */
    public function step()
    {
        if (!$this->cache_queue->isStarted()) {
            $this->deleteCacheWithoutCorrespondingQueueItems();
            $this->cache_queue->markAsStarted();
        }

        $queue_items = $this->cache_queue->fetchTopChunk();
        if (count($queue_items) === 0) {
            return;
        }

        $stocks = [];
        $items_to_delete = [];
        foreach ($queue_items as $item) {
            if ($item->isValidFilter()) {
                $stock = $this->tryCalculateStockForQueueItem($item);
                if ($stock) {
                    $stocks[$item->getFilterId()] = $stock;
                }
            }
        }
        $this->writeCollectedFilterStocksInCache($stocks);
        $this->cache_queue->deleteChunk($queue_items);
    }

    /**
     * @param shopSeofilterStock[] $stocks
     */
    private function writeCollectedFilterStocksInCache($stocks)
    {
        $this->cache_repository->storeFilterStocks(
            $this->cache_queue->getProductTypesHash(),
            $this->cache_queue->getCategoryId(),
            $stocks
        );
    }

    private function deleteCacheWithoutCorrespondingQueueItems()
    {
        $sql = '
SELECT DISTINCT filter_id
FROM shop_seofilter_catalog_cache
WHERE product_types_hash = :types_hash
	AND category_id = :category_id
	AND filter_id NOT IN (
		SELECT filter_id
		FROM shop_seofilter_catalog_cache_queue
		WHERE product_types_hash = :types_hash
			AND category_id = :category_id
	)
';

        $query_params = [
            'types_hash' => $this->cache_queue->getProductTypesHash(),
            'category_id' => $this->cache_queue->getCategoryId(),
        ];

        $query = $this->filter_model->query($sql, $query_params);

        foreach ($query as $row) {
            $this->cache_repository->delete(
                $this->cache_queue->getProductTypesHash(),
                $this->cache_queue->getCategoryId(),
                $row['filter_id']
            );
        }
    }

    private function tryCalculateStockForQueueItem(shopSeofilterCatalogCacheQueueItem $queue_item)
    {
        try {
            return $this->calculateStockForQueueItem($queue_item);
        } catch (Exception $e) {
            $this->logException(
                sprintf(
                    "Error calculate stock for queue_item: %s",
                    json_encode([
                        'filter_id' => $queue_item->getFilterId(),
                        'features_values' => $queue_item->getFeatureValues(),
                        'range_features_values' => $queue_item->getRangeFeatureValues()
                    ])
                ),
                $e
            );

            return null;
        }
    }

    /**
     * @param shopSeofilterCatalogCacheQueueItem $queue_item
     * @return shopSeofilterStock
     * @throws shopSeofilterFeatureNotFound
     */
    private function calculateStockForQueueItem(shopSeofilterCatalogCacheQueueItem $queue_item)
    {
        $stock = $queue_item->isFilterWithRangeValues()
            ? $this->getStockForQueueItemWithRangeFilter($queue_item)
            : $this->getStockForQueueItemWithStrictFilter($queue_item);

        $this->pushFilterStock($queue_item, $stock);

        if (!$stock->isDefined()) {
            $this->logWarning('Сохранение неопределенного stock', [
                'queue_item' => $queue_item,
            ]);
        }

        return $stock;
    }

    /**
     * @param shopSeofilterCatalogCacheQueueItem $queue_item
     * @return shopSeofilterStock
     * @throws shopSeofilterFeatureNotFound
     */
    private function getStockForQueueItemWithRangeFilter(shopSeofilterCatalogCacheQueueItem $queue_item)
    {
        $filter_params = $this->buildFilterParamsWithRanges($queue_item);
        if (!$filter_params) {
            throw new shopSeofilterFeatureNotFound();
        }

        return $this->catalog_stock_calculator->calculate($filter_params);
    }

    private function buildFilterParamsWithRanges(shopSeofilterCatalogCacheQueueItem $queue_item)
    {
        $params = $this->buildFilterParams($queue_item->getFeatureValues());

        foreach ($queue_item->getRangeFeatureValues() as $feature_id => $range_params) {
            if ($feature_id === 'price_min' || $feature_id === 'price_max') {
                $code = $feature_id;
            } else {
                $feature = shopSeofilterFilterFeatureValuesHelper::getFeatureById($feature_id);
                if (!$feature) {
                    return null;
                }

                $code = $feature->code;
            }

            $params[$code] = $range_params;
        }

        return $params;
    }

    /**
     * @param shopSeofilterCatalogCacheQueueItem $queue_item
     * @return shopSeofilterStock
     * @throws shopSeofilterFeatureNotFound
     */
    private function getStockForQueueItemWithStrictFilter(shopSeofilterCatalogCacheQueueItem $queue_item)
    {
        $combination = $this->buildQueueItemCombination($queue_item);

        $stock = $this->calculateStockForCombinationByCache($combination);
        if (!$stock->isDefined()) {
            $stock = $this->calculateStockForCombinationByShopCatalog($combination);
        }

        return $stock;
    }

    /**
     * @param shopSeofilterFeatureValuesCombination $combination
     * @return shopSeofilterStock
     * @throws shopSeofilterNoFeatureValueInCombination
     */
    private function calculateStockForCombinationByCache(shopSeofilterFeatureValuesCombination $combination)
    {
        $combinations_groups = $this->buildCombinationsGroupsByExtractingOneValue($combination);

        foreach ($combinations_groups as $combinations_group) {
            $stock = $this->calculateStockByCacheForValueExtractionGroup($combinations_group);
            if ($stock->isDefined()) {
                return $stock;
            }
        }

        $combinations_group = $this->buildCombinationsGroupByExtractingOneFeature($combination);
        if ($combinations_group) {
            $stock = $this->calculateStockByCacheForFeatureExtractionGroup($combinations_group);
            if ($stock->isDefined()) {
                return $stock;
            }
        }

        return shopSeofilterUndefinedStock::make();
    }

    /**
     * @param shopSeofilterFeatureValuesCombinationsGroup $combinations_group
     * @return shopSeofilterStock
     */
    private function calculateStockByCacheForValueExtractionGroup(shopSeofilterFeatureValuesCombinationsGroup $combinations_group)
    {
        $IN_STOCK_ONLY = 0;
        $ANY = 1;

        $every_combinations_is_empty = [
            $IN_STOCK_ONLY => null,
            $ANY => null,
        ];
        $one_combination_have_products = [
            $IN_STOCK_ONLY => null,
            $ANY => null,
        ];

        $combinations = $combinations_group->getCombinations();
        $empty_combinations_count = [
            $IN_STOCK_ONLY => 0,
            $ANY => 0,
        ];

        foreach ($combinations as $combination) {
            if ($this->isCombinationCached($combination)) {
                $stock = $this->getCachedStockForCombination($combination);
            } else {
                $stock = $this->calculateStockForCombinationByCache($combination);
            }

            if ($stock->isDefined()) {
                if ($stock->haveInStock()) {
                    $one_combination_have_products[$IN_STOCK_ONLY] = true;
                } else {
                    $empty_combinations_count[$IN_STOCK_ONLY]++;
                }

                if ($stock->haveAny()) {
                    $one_combination_have_products[$ANY] = true;
                } else {
                    $empty_combinations_count[$ANY]++;
                }

                if (
                    $one_combination_have_products[$IN_STOCK_ONLY] === true
                    && $one_combination_have_products[$ANY] === true
                ) {
                    break;
                }
            }
        }

        if ($empty_combinations_count[$IN_STOCK_ONLY] === count($combinations)) {
            $every_combinations_is_empty[$IN_STOCK_ONLY] = true;
        }

        if ($empty_combinations_count[$ANY] === count($combinations)) {
            $every_combinations_is_empty[$ANY] = true;
        }


        $have_products = [
            $IN_STOCK_ONLY => null,
            $ANY => null,
        ];

        if ($every_combinations_is_empty[$IN_STOCK_ONLY]) {
            $have_products[$IN_STOCK_ONLY] = false;
        } elseif ($one_combination_have_products[$IN_STOCK_ONLY]) {
            $have_products[$IN_STOCK_ONLY] = true;
        }

        if ($every_combinations_is_empty[$ANY]) {
            $have_products[$ANY] = false;
        } elseif ($one_combination_have_products[$ANY]) {
            $have_products[$ANY] = true;
        }


        if (is_bool($have_products[$IN_STOCK_ONLY]) && is_bool($have_products[$ANY])) {
            return shopSeofilterDefinedStock::make(
                $have_products[$IN_STOCK_ONLY],
                $have_products[$ANY]
            );
        } else {
            return shopSeofilterUndefinedStock::make();
        }
    }

    /**
     * @param shopSeofilterFeatureValuesCombinationsGroup $combinations_group
     * @return shopSeofilterStock
     */
    private function calculateStockByCacheForFeatureExtractionGroup(shopSeofilterFeatureValuesCombinationsGroup $combinations_group)
    {
        $combinations = $combinations_group->getCombinations();
        $empty_combinations_count = 0;

        foreach ($combinations as $combination) {
            if ($this->isCombinationCached($combination)) {
                $stock = $this->getCachedStockForCombination($combination);
            } else {
                $stock = $this->calculateStockForCombinationByCache($combination);
            }

            if (!$stock->isDefined() || $stock->haveInStock() || $stock->haveAny()) {
                break;
            }

            $empty_combinations_count++;
        }

        if ($empty_combinations_count === count($combinations)) {
            return shopSeofilterDefinedStock::make(false, false);
        } else {
            return shopSeofilterUndefinedStock::make();
        }
    }

    /**
     * @param shopSeofilterCatalogCacheQueueItem $queue_item
     * @return shopSeofilterFeatureValuesCombination
     */
    private function buildQueueItemCombination(shopSeofilterCatalogCacheQueueItem $queue_item)
    {
        return new shopSeofilterFeatureValuesCombination($queue_item->getFilterId(), $queue_item->getFeatureValues());
    }

    private function isCombinationCached(shopSeofilterFeatureValuesCombination $combination)
    {
        if (array_key_exists($combination->getFilterId(), $this->intermediate_stock_cache)) {
            $cached_stock = $this->intermediate_stock_cache[$combination->getFilterId()];
            $is_cached = $cached_stock->isDefined();
        } else {
            $is_cached = $this->cache_repository->isFilterStockStored(
                $this->cache_queue->getProductTypesHash(),
                $this->cache_queue->getCategoryId(),
                $combination->getFilterId()
            );
        }

        return $is_cached;
    }

    /**
     * @param shopSeofilterFeatureValuesCombination $combination
     * @return shopSeofilterStock
     */
    private function getCachedStockForCombination(shopSeofilterFeatureValuesCombination $combination)
    {
        if (!array_key_exists($combination->getFilterId(), $this->intermediate_stock_cache)) {
            $stock = $this->cache_repository->fetchFilterStock(
                $this->cache_queue->getProductTypesHash(),
                $this->cache_queue->getCategoryId(),
                $combination->getFilterId()
            );

            if (!$stock->isDefined()) {
                $this->intermediate_stock_cache[$combination->getFilterId()] = $stock;
            }
        } else {
            $stock = $this->intermediate_stock_cache[$combination->getFilterId()];
        }

        if (!$stock->isDefined()) {
            $this->logWarning('Получен неопределенный stock из кеша', [
                'combination' => $combination,
            ]);
        }

        return $stock;
    }

    /**
     * @param shopSeofilterFeatureValuesCombination $combination
     * @return shopSeofilterFeatureValuesCombinationsGroup[]
     * @throws shopSeofilterNoFeatureValueInCombination
     */
    private function buildCombinationsGroupsByExtractingOneValue(shopSeofilterFeatureValuesCombination $combination)
    {
        $groups = [];

        foreach ($combination->getFeatureValues() as $feature_id => $value_ids) {
            if (count($value_ids) === 1) {
                continue;
            }

            $group_combinations = [];

            foreach ($value_ids as $value_id) {
                $fv = $combination->getFeatureValuesWithoutOneValue($feature_id, $value_id);
                $filter_id = $this->findFilterByFeatureValues($fv);

                if (!$filter_id) {
                    continue;
                }

                $group_combinations[] = new shopSeofilterFeatureValuesCombination($filter_id, $fv);
            }

            if (count($group_combinations) > 0) {
                $groups[] = new shopSeofilterFeatureValuesCombinationsGroup($group_combinations);
            }
        }

        return $groups;
    }

    /**
     * @param shopSeofilterFeatureValuesCombination $combination
     * @return shopSeofilterFeatureValuesCombinationsGroup|null
     * @throws shopSeofilterNoFeatureValueInCombination
     */
    private function buildCombinationsGroupByExtractingOneFeature(shopSeofilterFeatureValuesCombination $combination)
    {
        $feature_values = $combination->getFeatureValues();
        if (count($feature_values) === 1) {
            return null;
        }

        $group_combinations = [];

        foreach ($feature_values as $feature_id => $value_ids) {
            $fv = $combination->getFeatureValuesWithoutOneFeature($feature_id);
            $filter_id = $this->findFilterByFeatureValues($fv);

            if (!$filter_id) {
                continue;
            }

            $group_combinations[] = new shopSeofilterFeatureValuesCombination($filter_id, $fv);
        }

        return count($group_combinations) > 0
            ? new shopSeofilterFeatureValuesCombinationsGroup($group_combinations)
            : null;
    }

    private function findFilterByFeatureValues(array $feature_values)
    {
        try {
            $params = $this->buildFilterParams($feature_values);
        } catch (shopSeofilterFeatureNotFound $e) {
            return null;
        }

        $feature_values_count = 0;
        foreach ($feature_values as $feature_id => $value_ids) {
            $feature_values_count += count($value_ids);
        }

        $hash = shopSeofilterFilterFeatureValuesHelper::hash($params);

        if (!array_key_exists($hash, $this->filter_ids_by_hash)) {
            $this->filter_ids_by_hash[$hash] = $this->filter_model
                ->select('id')
                ->where('feature_value_hash = :h', ['h' => $hash])
                ->where('feature_values_count = :c', ['c' => $feature_values_count])
                ->where('is_enabled = 1')
                ->fetchField();
        }

        return $this->filter_ids_by_hash[$hash];
    }

    /**
     * @param shopSeofilterFeatureValuesCombination $combination
     * @return shopSeofilterDefinedStock
     * @throws shopSeofilterFeatureNotFound
     */
    private function calculateStockForCombinationByShopCatalog(shopSeofilterFeatureValuesCombination $combination)
    {
        $filter_params = $this->buildFilterParams($combination->getFeatureValues());

        return $this->catalog_stock_calculator->calculate($filter_params);
    }

    private function pushFilterStock(shopSeofilterCatalogCacheQueueItem $queue_item, shopSeofilterStock $stock)
    {
        $this->intermediate_stock_cache[$queue_item->getFilterId()] = $stock;
    }

    private function buildFilterParams($feature_values)
    {
        $params = [];
        foreach ($feature_values as $feature_id => $values) {
            $feature = shopSeofilterFilterFeatureValuesHelper::getFeatureById($feature_id);

            if (!$feature) {
                throw new shopSeofilterFeatureNotFound(sprintf("Feature with id %s not found", $feature_id));
            }

            $params[$feature->code] = array_values($values);
        }

        return $params;
    }

    public function isFinished()
    {
        return $this->cache_queue->isFinished();
    }

    private function logInfo($info, $context = [])
    {
        $this->log('info', $info, $context);
    }

    private function logError($error, $context = [])
    {
        $this->log('error', $error, $context);
    }

    private function logWarning($warning, $context = [])
    {
        $this->log('warning', $warning, $context);
    }

    private function log($level, $message, $context = [])
    {
        waLog::log($message, "seofilter_cache_generator.{$level}.log");
        if (count($context) > 0) {
            waLog::dump($message, "seofilter_cache_generator.{$level}_context.log");
        }
    }

    private function logException($message, Exception $e, $context = [])
    {
        $message = sprintf(
            "%s\n%s: %s\n\n%s",
            $message,
            get_class($e),
            $e->getMessage(),
            $e->getTraceAsString()
        );
        $this->log('error', $message, $context);
    }
}
