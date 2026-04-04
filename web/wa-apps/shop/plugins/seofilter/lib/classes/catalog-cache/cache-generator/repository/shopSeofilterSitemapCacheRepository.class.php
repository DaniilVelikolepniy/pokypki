<?php

class shopSeofilterSitemapCacheRepository
{
    const MAX_INSERT_SIZE = 100;

    private $model;
    private $catalog_cache_model;

    public function __construct()
    {
        $this->model = new waModel();
        $this->catalog_cache_model = new shopSeofilterCatalogCacheModel();
    }

    public function isFilterStockStored($types_hash, $category_id, $filter_id)
    {
        $row = $this->catalog_cache_model
            ->select('1')
            ->where('product_types_hash = :h', ['h' => $types_hash])
            ->where('category_id = :f', ['f' => $filter_id])
            ->where('filter_id = :c', ['c' => $category_id])
            ->fetchField();

        return !!$row;
    }

    /**
     * @param $types_hash
     * @param $category_id
     * @param $filter_id
     * @return shopSeofilterStock
     */
    public function fetchFilterStock($types_hash, $category_id, $filter_id)
    {
        $cached_stock = $this->catalog_cache_model
            ->select('have_in_stock_products, have_any_products')
            ->where('product_types_hash = :h', ['h' => $types_hash])
            ->where('category_id = :f', ['f' => $filter_id])
            ->where('filter_id = :c', ['c' => $category_id])
            ->fetchAssoc();

        if (!$cached_stock) {
            return shopSeofilterUndefinedStock::make();
        }

        $have_in_stock_products = $cached_stock['have_in_stock_products'] == '1';
        $have_any_products = $cached_stock['have_any_products'] == '1';

        return shopSeofilterDefinedStock::make($have_in_stock_products, $have_any_products);
    }

    public function storeFilterStock(
        $types_hash,
        $category_id,
        $filter_id,
        shopSeofilterStock $stock
    ) {
        if ($stock->isDefined()) {
            $result = $this->catalog_cache_model->insert([
                'product_types_hash' => $types_hash,
                'category_id' => $category_id,
                'filter_id' => $filter_id,
                'have_in_stock_products' => $stock->haveInStock() ? '1' : '0',
                'have_any_products' => $stock->haveAny() ? '1' : '0',
            ], waModel::INSERT_ON_DUPLICATE_KEY_UPDATE);
        } else {
            $result = $this->catalog_cache_model->deleteByField([
                'product_types_hash' => $types_hash,
                'category_id' => $category_id,
                'filter_id' => $filter_id,
            ]);
        }

        return !!$result;
    }

    /**
     * @param string $types_hash
     * @param int $category_id
     * @param shopSeofilterStock[] $filter_stocks
     */
    public function storeFilterStocks($types_hash, $category_id, $filter_stocks)
    {
        if (count($filter_stocks) === 0) {
            return;
        }

        $filters_to_delete = [];

        $query_params = [
            'hash' => $types_hash,
            'c_id' => $category_id,
        ];
        $values_parts = [];
        $index = 1;
        foreach ($filter_stocks as $filter_id => $stock) {
            if (!$stock->isDefined()) {
                $filters_to_delete[] = $filter_id;

                continue;
            }

            $values_parts[] = "(:hash, :c_id, :{$index}f_id, :{$index}in_stock, :{$index}any)";
            $query_params["{$index}f_id"] = $filter_id;
            $query_params["{$index}in_stock"] = $stock->haveInStock() ? '1' : '0';
            $query_params["{$index}any"] = $stock->haveAny() ? '1' : '0';

            $index++;

            if (count($values_parts) > self::MAX_INSERT_SIZE) {
                $this->executeFilterStocksChunkInsert($values_parts, $query_params);

                $query_params = [
                    'hash' => $types_hash,
                    'c_id' => $category_id,
                ];
                $values_parts = [];
                $index = 1;
            }
        }

        if (count($filters_to_delete) > 0) {
            $this->catalog_cache_model->deleteByField([
                'product_types_hash' => $types_hash,
                'category_id' => $category_id,
                'filter_id' => $filters_to_delete,
            ]);
        }

        $this->executeFilterStocksChunkInsert($values_parts, $query_params);
    }

    private function executeFilterStocksChunkInsert($values_parts, $query_params)
    {
        if (count($values_parts) === 0) {
            return;
        }

        $values_statement = implode(', ', $values_parts);

        $inert_sql = "
INSERT INTO shop_seofilter_catalog_cache
(product_types_hash, category_id, filter_id, have_in_stock_products, have_any_products)
VALUES
{$values_statement}
ON DUPLICATE KEY UPDATE 
	have_in_stock_products = VALUES(have_in_stock_products),
	have_any_products = VALUES(have_any_products)
";

        $this->model->exec($inert_sql, $query_params);
    }

    public function getCategoriesFiltersCollection()
    {
        return new shopSeofilterCachedCategoryFiltersCollection();
    }

    public function getAllFiltersCollection()
    {
        return new shopSeofilterCachedSitemapFiltersCollection();
    }

    public function delete($types_hash, $category_id, $filter_id)
    {
        return $this->catalog_cache_model->deleteByField([
            'product_types_hash' => $types_hash,
            'category_id' => $category_id,
            'filter_id' => $filter_id,
        ]);
    }

    public function isCacheEmpty()
    {
        $count = $this->catalog_cache_model
            ->select('COUNT(*)')
            ->fetchField();

        return intval($count) === 0;
    }
}
