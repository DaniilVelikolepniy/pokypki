<?php

class shopKmsuppliersPluginSkuModel extends shopKmsuppliersPluginModel
{
    protected $table = 'shop_kmsuppliers_sku';

    const UNRELATED = 'unrelated';
    const RELATED   = 'related';
    const EXCLUDED  = 'excluded';

    /**
     * @param $supplier_id
     *
     * @return array
     */
    public function getExistingSkus($supplier_id)
    {
        return $this->query(
            "SELECT id, supplier_id, article, description, `group` FROM {$this->table} WHERE supplier_id = i:id",
            ['id' => $supplier_id]
        )->fetchAll('article');
    }

    protected function getSuppliersSkuQuery($skus_type, $start = 0, $limit = 50, $search = null)
    {
        $search_sql = '';
        if ($search) {
            $collate = shopKmsuppliersPlugin::getImportSettings()->getMysqlCollate();

            $search_sql = "AND CONCAT(skus.article, ' ', sss.name, ' ', skus.description, ' ', IF(pdcts.name IS NULL, '', pdcts.name) , ' ', IF(pskus.name IS NULL, '', pskus.name), ' ', IF(pskus.sku IS NULL, '', pskus.sku)) LIKE '%" . $this->escape(
                    $search,
                    'like'
                ) . "%' collate $collate";
        }

        // Limit
        $limit_sql = '';
        if ($limit) {
            $limit = (int) $limit;
            if ($start) {
                $limit_sql = "LIMIT {$start}, {$limit}";
            } else {
                $limit_sql = "LIMIT {$limit}";
            }
        }

        $sku_type_sql = "";
        if ($skus_type === self::UNRELATED) {
            $sku_type_sql = " AND pskus.product_id IS NULL AND skus.exclude = 0";
        } elseif ($skus_type === self::RELATED) {
            $sku_type_sql = " AND pskus.product_id IS NOT NULL AND skus.exclude = 0";
        } elseif ($skus_type === self::EXCLUDED) {
            $sku_type_sql = " AND skus.exclude = 1";
        }

        $q = [
            'SELECT' => [
                'mod' => [],
                'fields' => [
                    'skus.article article',
                    'skus.id article_id',
                    'sss.id supplier_id',
                    'sss.name supplier_name',
                    'skus.description description',
                    'skus.exclude exclude',
                    'pdcts.id product_id',
                    'pdcts.name product_name',
                    'pskus.id product_sku_id',
                    'pskus.name product_sku_name',
                    'pskus.sku product_sku_sku',
                ],
            ],
            'FROM' => "FROM {$this->table} skus",
            'LEFT JOIN' => [
                'shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id',
                'shop_product_skus pskus ON skus.product_sku_id = pskus.id',
                'shop_product pdcts ON pskus.product_id = pdcts.id',
            ],
            'WHERE' => [
                'skus.supplier_id IN (i:sid)',
                $sku_type_sql,
                $search_sql,
            ],
            'ORDER' => 'ORDER BY skus.exclude, skus.id',
            'LIMIT' => $limit_sql,
        ];

        return $q;
    }

    /**
     * @param array $query
     *
     * @return string
     */
    protected function buildQuery($query)
    {
        $q = [];
        foreach ($query as $type => $item) {
            $method = 'buildQuery' . ucfirst(strtolower($type));
            if (method_exists($this, $method)) {
                $q[] = $this->$method($item);
            } else {
                $q[] = $this->buildQueryComponent($type, $item);
            }
        }

        return implode("\n", $q);
    }

    protected function buildQuerySelect($vals)
    {
        $q = ['SELECT'];
        if (!empty($vals['mod'])) {
            $q[] = implode(' ', $vals['mod']);
        }
        $q[] = implode(', ', $vals['fields']);

        return implode(' ', $q);
    }

    protected function buildQueryWhere($vals)
    {
        return implode(' ', ['WHERE', implode(' ', $vals)]);
    }


    protected function buildQueryComponent($type, $vals)
    {
        if (is_array($vals)) {
            $q = $type . ' ' . implode(' ' . $type . ' ', $vals);
        } else {
            $q = $vals;
        }

        return $q;
    }

    /**
     * @param      $id
     * @param      $skus_type
     * @param int  $start
     * @param int  $limit
     * @param null $search
     * @param null $total_rows
     *
     * @return array|bool|waDbResultDelete|waDbResultInsert|waDbResultReplace|waDbResultSelect|waDbResultUpdate
     */
    public function getSuppliersSkus($id, $skus_type, $start = 0, $limit = 50, $search = null, &$total_rows = null)
    {
        if (!$id) {
            return false;
        }
        if (!is_array($id)) {
            $id = [$id];
        }

        $q = $this->getSuppliersSkuQuery($skus_type, $start, $limit, $search);
        // Count total number of rows
        if ($total_rows) {
            $q['SELECT']['mod'][] = 'SQL_CALC_FOUND_ROWS';
        }
        $q = $this->buildQuery($q);

        $result = $this->query($q, ['sid' => $id]);
        $result = $result->fetchAll();
        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        return $result;
    }

    /**
     * @param      $id
     * @param      $skus_type
     * @param int  $start
     * @param int  $limit
     * @param null $search
     * @param null $total_rows
     *
     * @return array|bool|waDbResultDelete|waDbResultInsert|waDbResultReplace|waDbResultSelect|waDbResultUpdate
     */
    public function getSuppliersSkusWithHistory(
        $import_id,
        $id,
        $skus_type,
        $start = 0,
        $limit = 50,
        $search = null,
        &$total_rows = null
    ) {
        if (!$id) {
            return false;
        }
        if (!is_array($id)) {
            $id = [$id];
        }

        $q = $this->getSuppliersSkuQuery($skus_type, $start, $limit, $search);
        $q['SELECT']['fields'][] = 'kih.price history_price';
        $q['LEFT JOIN'][] = 'shop_kmsuppliers_import_history kih ON kih.supplier_sku_id = skus.id AND kih.import_id = i:import_id';
        // Count total number of rows
        if ($total_rows) {
            $q['SELECT']['mod'][] = 'SQL_CALC_FOUND_ROWS';
        }
        $q = $this->buildQuery($q);

        $result = $this->query($q, ['sid' => $id, 'import_id' => $import_id]);
        $result = $result->fetchAll();
        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        return $result;
    }

    /**
     * Updates shop_kmsuppliers_sku from shop_kmsuppliers_import_current with
     * new articles from current supplier's price
     */
    public function updateFromPriceOld(int $supplierId): waDbResultInsert
    {
        $user_id = wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId();
        $date = date('Y-m-d H:i:s');
        $q = "INSERT INTO {$this->table}
              SELECT
                NULL,
                ic.supplier_id,
                ic.article,
                ic.description,
                ic.group,
                0,
                0,
                '{$date}',
                NULL,
                {$user_id}
              FROM shop_kmsuppliers_import_current ic
              LEFT JOIN {$this->table} s2 ON s2.article = ic.article AND s2.supplier_id = i:supplier_id
              WHERE s2.id IS NULL";

        return $this->query($q, ['supplier_id' => $supplierId]);
    }

    /**
     * Updates shop_kmsuppliers_sku from shop_kmsuppliers_import_current with
     * new articles from current supplier's price
     *
     * попробуем совет техподдержки wa
     */
    public function updateFromPrice(int $supplierId): waDbResultInsert
    {
        $user_id = wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId();
        $date = date('Y-m-d H:i:s');
        $q = <<<SQL
INSERT INTO shop_kmsuppliers_sku
    SELECT NULL,
           ic.supplier_id,
           ic.article,
           ic.description,
           ic.group,
           0,
           0,
           '{$date}',
           NULL,
           {$user_id}
    FROM shop_kmsuppliers_import_current ic
    WHERE NOT EXISTS(
              SELECT 1
              FROM shop_kmsuppliers_sku s2
              WHERE s2.supplier_id = ic.supplier_id
                AND s2.article = ic.article
    )
    AND ic.supplier_id = {$supplierId}
SQL;

        return $this->query($q);
    }

    /**
     * Get all possible information for suppliers sku in current import:
     * - sku id
     * - sku article
     * - sku description
     * - sku group
     * - sku price from current price (current import)
     * - sku count from current price (current import)
     * - sku row number in current price
     * - sku's supplier id
     * - sku's supplier name
     * - related product id
     * - related product name
     * - related product sku id
     * - related product sku sku
     * - related product sku name
     * - related product sku price
     * - related product sku purchase price
     * - related product or related product sku stock count
     * - related product category name
     * - related product category id
     * - related product set name
     * - related product set id
     * - related product type name
     * - related product type id
     * - related product brand feature name (if present)
     * - related product brand feature id (if present)
     * - related product brand feature value (if present)
     *
     * @param array|int $suppliers Supplier id
     * @param int|bool  $product_sku_id Product sku id
     * @param int|bool  $stock_id Shop stock id
     *
     * @return array
     */
    public function getFullInfo($suppliers, $product_sku_id = false, $offset = 0, $limit = 0, $import_id = 0)
    {
        if (!is_array($suppliers)) {
            $suppliers = [$suppliers];
        }

        $limit_sql = "";
        if ($limit) {
            $limit_sql = 'LIMIT i:start, i:limit';
        }

        $use_product_sku = 's2.product_sku_id > 0';
        if ($product_sku_id) {
            $use_product_sku = 's.product_sku_id = i:product_sku_id';
        }

        $exclude_set = "";
        if ($import_id && shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id) {
            $exclude_set = ' AND pp2.id NOT IN (SELECT product_id FROM shop_set_products WHERE set_id IN (s:exclude_set))';
        }

        $sql = <<<SQL
SELECT DISTINCT pp2.id distinct_product_ids FROM shop_product pp2
LEFT JOIN shop_product_skus psk2 ON psk2.product_id = pp2.id
LEFT JOIN shop_kmsuppliers_sku s2 ON s2.product_sku_id = psk2.id                
LEFT JOIN shop_kmsuppliers_import_current ic2 ON ic2.article = s2.article AND ic2.supplier_id = s2.supplier_id
WHERE
  %s
  AND ic2.supplier_id IN (s:suppliers)
  AND s2.exclude = 0
  AND ic2.row > 0
  %s
  group by distinct_product_ids
ORDER BY pp2.id
%s
SQL;
        $q = sprintf($sql, $use_product_sku, $exclude_set, $limit_sql);

        $time = [time()];
        $memory = [memory_get_usage(false)];

        $distinct_product_ids = $this->query(
            $q,
            [
                'suppliers' => $suppliers,
                'product_sku_id' => $product_sku_id,
                'start' => $offset,
                'limit' => $limit,
                'exclude_set' => shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id,
            ]
        )->fetchAll('distinct_product_ids');

        $time[] = time();
        $memory[] = memory_get_usage(false);
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'Data fetch distinct_product_ids: %d Kb / %s sec',
                ($memory[1] - $memory[0]) / 1024,
                date('s', $time[1] - $time[0])
            ),
            false
        );

        $q = <<<SQL
SELECT
  /* suppliers sku info */
  s.id supplier_sku_id,
  s.article supplier_sku_article,
  s.description supplier_sku_description,
  /* current import sku info */
  ic.group supplier_sku_group,
  ic.price supplier_sku_price,
  ic.count supplier_sku_count,
  ic.row supplier_sku_row,
  ic.other_fields supplier_sku_other_fields,
  /* supplier info */
  sup.id supplier_id,
  sup.name supplier_name,
  /* product info */
  pp.id product_id,
  pp.name product_name,
  pp.status status,
  pp.sku_id product_default_sku_id,
  pp.currency product_currency,
  /* product sku info */
  psk.id product_sku_id,
  psk.sku product_sku_sku,
  psk.name product_sku_name,
  psk.price product_sku_price,
  psk.available product_sku_available,
  psk.purchase_price product_sku_purchase_price,
  psk.compare_price product_sku_compare_price,
  /* product sku stock info */
  psk.count product_sku_count,
  ps.stock_id product_sku_stock_id,
  ps.count product_sku_count_stocks,
  /* product category info */
  sc.name category_name,
  sc.id category_id,
  ss.name set_name,
  ss.id set_id,
  /* product type info */
  st.name type_name,
  st.id type_id
  /* product feature brand info */
FROM {$this->table} s
LEFT JOIN shop_product_skus psk ON psk.id = s.product_sku_id
JOIN shop_product pp ON pp.id = psk.product_id AND pp.id IN (s:distinct_product_ids)
LEFT JOIN shop_kmsuppliers_import_current ic ON ic.article = s.article AND ic.supplier_id = s.supplier_id
LEFT JOIN shop_kmsuppliers_supplier sup ON sup.id = s.supplier_id
LEFT JOIN shop_product_stocks ps ON ps.sku_id = s.product_sku_id
LEFT JOIN shop_category_products scp ON scp.product_id = pp.id
LEFT JOIN shop_category sc ON sc.id = scp.category_id
LEFT JOIN shop_set_products ssp ON ssp.product_id = pp.id
LEFT JOIN shop_set ss ON ss.id = ssp.set_id
LEFT JOIN shop_type st ON st.id = pp.type_id
WHERE
  /* only if sku presents in current import */
  ic.row > 0
  AND s.exclude = 0
ORDER BY pp.id, psk.id
SQL;

        $prdcts = $this->query($q, ['distinct_product_ids' => array_keys($distinct_product_ids)])
            ->fetchAll('supplier_sku_id', 2);

        $time[] = time();
        $memory[] = memory_get_usage(false);
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'Data fetch supplier_sku_id: %d Kb / %s sec',
                ($memory[2] - $memory[1]) / 1024,
                date('s', $time[2] - $time[1])
            ),
            false
        );

        if ($prdcts) {
            $prdcts_brands = [];
            $settings = new shopKmsuppliersPluginSettings();
            if ($brand_feature_id = $settings->isBrandFeatureChosen()) {
                $q = "SELECT
                      s.id supplier_sku_id,
                      /* product feature brand info */
                      sf.name feature_name,
                      sf.id feature_id,
                      sfvv.id feature_value_id,
                      sfvv.value feature_value
                    FROM {$this->table} s
                    LEFT JOIN shop_product_skus psk ON psk.id = s.product_sku_id
                    LEFT JOIN shop_product_features spf ON spf.product_id = psk.product_id
                    LEFT JOIN shop_feature_values_varchar sfvv ON sfvv.id = spf.feature_value_id
                    LEFT JOIN shop_feature sf ON sf.id = spf.feature_id
                    WHERE
                      sf.id = i:brand_f_id
                      /* only if sku presents in current import */
                      AND s.id in (i:supplier_sku_ids)";
                $prdcts_brands = $this->query(
                    $q,
                    [
                        'supplier_sku_ids' => array_keys($prdcts),
                        'brand_f_id' => $brand_feature_id,
                    ]
                )->fetchAll('supplier_sku_id');
            }
            $no_brand = [
                'feature_name' => false,
                'feature_id' => false,
                'feature_value_id' => false,
                'feature_value' => false,
            ];
            foreach ($prdcts as $id => $prdct) {
                foreach ($prdct as $pid => $val) {
                    $prdcts[$id][$pid] = $prdcts[$id][$pid] + (isset($prdcts_brands[$id]) ? $prdcts_brands[$id] : $no_brand);

//                    if ($val['product_sku_stock_id']) {
//                        if (!is_array($prdcts[$id][$pid]['product_sku_count'])) {
//                            $prdcts[$id][$pid]['product_sku_count'] = array(
//                                $val['product_sku_stock_id'] => $val['product_sku_count']
//                            );
//                        } else {
//                            $prdcts[$id][$pid]['product_sku_count'][$val['product_sku_stock_id']] = $val['product_sku_count'];
//                        }
//                    }
//
//                    unset($prdcts[$id][$pid]['product_sku_stock_id']);
                    $prdcts[$id][$pid]['supplier_sku_id'] = $id;
                }
            }
        }
        unset($distinct_product_ids);

        return $prdcts;
    }

    public function countProductsInImport($suppliers, $import_id)
    {
        if (!is_array($suppliers)) {
            $suppliers = [$suppliers];
        }
        $exclude_set = "";
        if (shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id) {
            $exclude_set = "AND pp.id NOT IN (SELECT product_id FROM shop_set_products WHERE set_id IN (s:exclude_set))";
        }
        $q = "SELECT 
                  COUNT(DISTINCT(pp.id)) product_count, 
                  COUNT(DISTINCT(psk.id)) articles_count
                FROM {$this->table} s
                LEFT JOIN shop_kmsuppliers_import_current ic ON ic.article = s.article AND ic.supplier_id = s.supplier_id
                LEFT JOIN shop_product_skus psk ON psk.id = s.product_sku_id
                LEFT JOIN shop_product pp ON pp.id = psk.product_id
                WHERE
                  ic.supplier_id IN (s:suppliers)
                  AND s.product_sku_id > 0
                  AND s.exclude = 0
                  AND ic.row > 0
                  {$exclude_set}";

        $prdcts_count = $this->query(
            $q,
            [
                'suppliers' => $suppliers,
                'exclude_set' => shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id,
            ]
        )->fetch();

        return $prdcts_count ? $prdcts_count : ['product_count' => 0, 'articles_count' => 0];
    }

    public function getAllEnabledSkus()
    {
        $q = "SELECT * FROM {$this->table} s
              LEFT JOIN shop_kmsuppliers_supplier sup ON sup.id = s.supplier_id
              WHERE
                s.exclude = 0 AND
                sup.delete = 0 AND
                sup.enable = 1";

        return $this->query($q)->fetchAll('article');
    }

    public function getAutocompleteSkus($q, $psku_id)
    {
        $q = "SELECT
                s.id sku_id,
                s.article sku_article,
                s.description sku_description,
                s.product_sku_id product_sku_id,
                sup.name supplier_name
              FROM {$this->table} s
              LEFT JOIN shop_kmsuppliers_supplier sup ON (sup.id = s.supplier_id AND sup.id NOT IN (SELECT supplier_id FROM {$this->table} s2 WHERE s2.product_sku_id = i:psku_id))
              WHERE
                s.exclude = 0 AND
                s.product_sku_id = 0 AND
                sup.delete = 0 AND
                sup.enable = 1 AND
                (s.article LIKE '%" . $this->escape($q, 'like') . "%' OR s.description LIKE '%" . $this->escape(
                $q,
                'like'
            ) . "%')
              LIMIT 15";

        return $this->query($q, ['psku_id' => $psku_id])->fetchAll('sku_id');
    }

    public function bindShopSku($sku_id, $shop_sku_id)
    {
        if ($sku_id) {
            $ssup = new shopKmsuppliersPluginSupplierModel();

            $sku = $this->getById($sku_id);
            $supplier = $ssup->getById($sku['supplier_id']);

            // one supplier sku - one shop sku
            $exist = $this->getByField(
                [
                    'supplier_id' => $supplier['id'],
                    'product_sku_id' => $shop_sku_id,
                ]
            );

            if ($sku['id'] && $exist == false && $sku['product_sku_id'] != $shop_sku_id) {
                $this->updateById(
                    $sku_id,
                    [
                        'product_sku_id' => $shop_sku_id,
                        'last_update' => date("Y-m-d H:i:s"),
                    ]
                );

                return [
                    'id' => $sku['id'],
                    'article' => $sku['article'],
                    'supplier_name' => $supplier['name'],
                ];
            }

//                $this->errors = 'already';

            return 'Уже связан';
        }

//            $this->errors = 'no product with such id';

        return 'Нет продукта с таким идентификатором';
    }

    public function bindSupplierSku($sku_id, $shop_sku_id)
    {
        $supplier_id = waRequest::post('supplier_id', false, waRequest::TYPE_INT);

        if ($sku_id && $supplier_id) {
            // one supplier sku - one shop sku
            $exist = $this->getByField(
                [
                    'supplier_id' => $supplier_id,
                    'product_sku_id' => $shop_sku_id,
                ]
            );

//            // supplier sku used
//            $shop_sku_related = $ss->getByField(
//                array(
//                    'supplier_id' => $supplier_id,
//                    'id' => $sku_id
//                )
//            );
            if ($exist == false /*&& $shop_sku_related['product_sku_id'] == 0*/) {
                $result = $this->updateById(
                    $sku_id,
                    [
                        'product_sku_id' => $shop_sku_id,
                        'last_update' => date('Y-m-d H:i:s'),
                        'user_id' => wa()->getUser()->getId(),
                    ]
                );
                if (!$result) {
//                    $this->errors = 'update error';
                    return 'Ошибка обновления таблицы sku';
                }
                $ssku = new shopProductSkusModel();
                $shop_sku = $ssku->getById($shop_sku_id);
                $prdct = new shopProduct($shop_sku['product_id']);
                $sku_name = $shop_sku['sku'];
                if ($shop_sku['name']) {
                    $sku_name = $shop_sku['name'] . ' / ' . $shop_sku['sku'];
                }

                return [
                    'product_id' => $prdct->id,
                    'product_name' => $prdct->name,
                    'shop_sku_id' => $shop_sku_id,
                    'shop_sku_name' => $sku_name,
                ];
            }

//                $this->errors = 'this product sku is already bidden with this supplier';

            return 'Этот артикул уже связан с этим поставщиком';
        }

//            $this->errors = 'no ids';

        return 'Не передано идентификатора';
    }

    public function exclude($ids, $exclude)
    {
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        return $this->updateByField(
            'id',
            $ids,
            [
                'exclude' => $exclude,
                'last_update' => date('Y-m-d H:i:s'),
                'user_id' => wa()->getUser()->getId(),
            ]
        );
    }

    public function getByProductSkuId($sku_id)
    {
        return $this->query(
            "SELECT s.*, sup.* 
            FROM shop_kmsuppliers_sku s
            JOIN shop_kmsuppliers_supplier sup ON sup.id = s.supplier_id
            WHERE s.product_sku_id = i:sku_id",
            ['sku_id' => $sku_id]
        )->fetchAll('id');
    }

    public function deleteAllSuppliersSkus($id)
    {
        return $this->query(
            "DELETE i FROM {$this->table} i
            WHERE i.supplier_id = i:supplier_id",
            ['supplier_id' => $id]
        );
    }

    public function deleteUnrelated($ids)
    {
        return $this->deleteByField(['id' => $ids, 'product_sku_id' => 0]);
    }
}
