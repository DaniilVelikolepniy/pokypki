<?php

class shopSeofilterOldSeofilterCacheRepository
{
    private $logger;

    private $storefront_config_repository;
    private $cache_repository;
    private $model;

    public function __construct(shopSeofilterLogger $logger)
    {
        $this->logger = $logger;

        $this->storefront_config_repository = new shopSeofilterWaStorefrontConfigRepository();
        $this->cache_repository = new shopSeofilterCatalogCacheRepository();
        $this->model = new waModel();
    }

    public function transferToNewCache()
    {
        if (!$this->cache_repository->isCacheEmpty()) {
            $this->logNotEmptyCache();

            return;
        }

        $storefront_config = $this->getFirstStorefrontConfig();
        if (!$storefront_config) {
            $this->logNoStorefront();

            return;
        }

        $stock = $this->buildStorefrontStock($storefront_config);
        $cache_rows = $this->fetchOldCache($storefront_config);

        $types_hash = $storefront_config->getProductTypesHash();

        $total_filters_transferred_count = 0;
        foreach ($cache_rows as $row) {
            $category_id = $row['category_id'];
            $filter_ids = $this->getFilterIdsFromOldCacheRow($row);

            $this->storeNewCacheByOldRow($types_hash, $category_id, $filter_ids, $stock);

            $total_filters_transferred_count += count($filter_ids);
        }

        $this->logTransferFinished($total_filters_transferred_count);
    }

    private function getFirstStorefrontConfig()
    {
        $sql = '
SELECT storefront
FROM shop_seofilter_sitemap_cache
GROUP BY storefront
ORDER BY COUNT(*) DESC
';

        try {
            $storefront_rows = $this->model->query($sql);
        } catch (Exception $e) {
            return null;
        }

        foreach ($storefront_rows as $row) {
            $storefront = $row['storefront'];
            try {
                return $this->storefront_config_repository->getStorefrontConfig($storefront);
            } catch (shopSeofilterInvalidStorefront $e) {
            }
        }

        return null;
    }

    private function fetchOldCache(shopSeofilterStorefrontConfig $storefront_config)
    {
        $sql = '
SELECT category_id, filter_ids
FROM shop_seofilter_sitemap_cache
WHERE storefront = :storefront
';
        $query_params = [
            'storefront' => $storefront_config->getStorefront(),
        ];

        return $this->model->query($sql, $query_params);
    }

    private function buildStorefrontStock(shopSeofilterStorefrontConfig $storefront_config)
    {
        return $storefront_config->isShowOutOfStock()
            ? shopSeofilterDefinedStock::make(true, true)
            : shopSeofilterDefinedStock::make(true, false);
    }

    private function getFilterIdsFromOldCacheRow($old_cache_row)
    {
        if ($old_cache_row['filter_ids'] === '') {
            return [];
        }

        return array_map('intval', explode(',', $old_cache_row['filter_ids']));
    }

    private function storeNewCacheByOldRow($types_hash, $category_id, $filter_ids, shopSeofilterDefinedStock $stock)
    {
        foreach ($filter_ids as $filter_id) {
            $this->cache_repository->storeFilterStock(
                $types_hash,
                $category_id,
                $filter_id,
                $stock
            );
        }
    }

    public function deleteOldCache()
    {
        try {
            $this->model->exec('DROP TABLE shop_seofilter_sitemap_cache');
            $this->logger->info('Удаление старого кеша [ВЫПОЛНЕНО]: удалена таблица [shop_seofilter_sitemap_cache]');
        } catch (Exception $e) {
        }

        try {
            $this->model->exec('DROP TABLE shop_seofilter_sitemap_cache_queue');
            $this->logger->info('Удаление старого кеша [ВЫПОЛНЕНО]: удалена таблица [shop_seofilter_sitemap_cache_queue]');
        } catch (Exception $e) {
        }
    }

    private function logNotEmptyCache()
    {
        $this->logger->info('Перенос старого кеша [ПРОПУЩЕН]: новый кеш уже не пуст');
    }

    private function logNoStorefront()
    {
        $this->logger->info('Перенос старого кеша [ПРОПУЩЕН]: не найдено ни одной соответствующей витрины');
    }

    private function logTransferFinished($total_filters_transferred_count)
    {
        $this->logger->info("Перенос старого кеша [ВЫПОЛНЕН]: перенесены данные для [{$total_filters_transferred_count}] фильтра(ов)");
    }
}
