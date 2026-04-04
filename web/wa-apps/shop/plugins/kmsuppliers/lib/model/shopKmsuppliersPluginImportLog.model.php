<?php

/**
 * Class shopKmsuppliersPluginImportLogModel
 * table stores previous data for enable revert
 */
class shopKmsuppliersPluginImportLogModel extends waModel
{
    protected $table = 'shop_kmsuppliers_import_log';

    public function countRelated($import_id)
    {
        return $this->query(
            "SELECT COUNT(*) FROM {$this->table} WHERE import_id = i:import_id AND supplier_sku_id != 0",
            ['import_id' => $import_id]
        )->fetchField();
    }

    public function countUnRelated($import_id)
    {
        return $this->query(
            "SELECT COUNT(*) FROM {$this->table} WHERE import_id = i:import_id AND supplier_sku_id = 0",
            ['import_id' => $import_id]
        )->fetchField();
    }

    public function getImportLogSkus(
        $id,
        $start = 0,
        $limit = 50,
        $search = null,
        $filters = [],
        &$total_rows = null
    ) {
        if (!$id) {
            return false;
        }

        $search_sql = '';
        if ($search) {
            $collate = shopKmsuppliersPlugin::getImportSettings()->getMysqlCollate();

            $search_sql = "AND CONCAT(IF(ssk.article IS NULL, '', ssk.article), ' ', IF(ss.name IS NULL, '', ss.name), ' ', IF(sp.name IS NULL, '', sp.name), ' ', IF(sps.name IS NULL, '', sps.name), ' ', IF(sps.sku IS NULL, '', sps.sku)) LIKE '%" . $this->escape(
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

        // Count total number of rows
        $total_rows_sql = '';
        if ($total_rows) {
            $total_rows_sql = 'SQL_CALC_FOUND_ROWS';
        }

        $filter_sql = $this->getFiltersSql($filters);

        $q = "SELECT {$total_rows_sql}
            ssk.product_sku_id shop_sku_id
          FROM {$this->table} sil
          LEFT JOIN shop_kmsuppliers_import_skus ssis ON ssis.product_sku_id = sil.product_sku_id AND ssis.import_id = i:iid
          LEFT JOIN shop_kmsuppliers_sku ssk ON ssk.id = ssis.supplier_sku_id
          LEFT JOIN shop_kmsuppliers_supplier ss ON ss.id = ssk.supplier_id
          LEFT JOIN shop_product_skus sps ON sps.id = sil.product_sku_id
          LEFT JOIN shop_product sp ON sp.id = sps.product_id
          WHERE
            sil.import_id = i:iid
            AND sil.supplier_sku_id > 0
            {$search_sql}
            {$filter_sql['where']}
            GROUP BY ssk.product_sku_id
            {$filter_sql['having']}
            {$limit_sql}";

        $shop_sku_ids = $this->query($q, ['iid' => $id])->fetchAll('shop_sku_id', 1);
        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        $result = [];
        if ($shop_sku_ids) {
            $q = "SELECT
              sil.import_id import_id,
              ssk.article supplier_sku_article,
              ssk.id supplier_sku_id,
              sil.supplier_sku_id selected_supplier_sku_id,
              -- sic.row supplier_sku_price_row,
              ss.id supplier_id,
              ss.name supplier_name,
              sp.id product_id,
              sp.name product_name,
              sil.current_status product_status,
              sps.id product_sku_id,
              sps.name product_sku_name,
              sps.sku product_sku_sku,
              sil.current_available product_sku_available,
              ssis.supplier_sku_id supplier_sku_alternative_id,
              ssis.purchase_price product_sku_purchase_price,
              sil.current_purchase_price product_sku_current_purchase_price,
              ssis.price product_sku_price,
              sil.current_price product_sku_current_price,
              ssis.count product_sku_count,
              sil.current_count product_sku_current_count,
              sil.current_counts product_sku_current_counts,
              sil.justrelated justrelated,
              sil.ignore 'ignore',
              sil.markup_rule_id markup_id,
              sm.name markup_name,
              sm.type markup_type,
              ssis.markup_id supplier_sku_markup_id,
              sm2.type supplier_sku_markup_type,
              sm2.name supplier_sku_markup_name
        FROM {$this->table} sil
        LEFT JOIN shop_kmsuppliers_import_skus ssis ON ssis.product_sku_id = sil.product_sku_id AND ssis.import_id = i:iid
        LEFT JOIN shop_kmsuppliers_sku ssk ON ssk.id = ssis.supplier_sku_id
        LEFT JOIN shop_kmsuppliers_supplier ss ON ss.id = ssk.supplier_id
        -- LEFT JOIN shop_kmsuppliers_import_current sic ON sic.article = ssk.article
        LEFT JOIN shop_kmsuppliers_markup sm ON sm.id = sil.markup_rule_id
        LEFT JOIN shop_kmsuppliers_markup sm2 ON sm2.id = ssis.markup_id
        LEFT JOIN shop_product_skus sps ON sps.id = sil.product_sku_id
        LEFT JOIN shop_product sp ON sp.id = sps.product_id
        WHERE
          sil.import_id = i:iid
          AND sil.product_sku_id IN (i:shop_sku_ids)
        ORDER BY sil.justrelated DESC, sp.id ASC";

            $result = $this->query($q, [
                'iid' => $id,
                'shop_sku_ids' => array_keys($shop_sku_ids),
            ])->fetchAll('product_sku_id', 2);

            foreach ($result as $k => $v) {
                $result[$k] = [
                    'product_sku_current_count' => $v[0]['product_sku_current_count'],
                    'product_sku_current_counts' => $v[0]['product_sku_current_counts'],
                    'product_sku_current_price' => $v[0]['product_sku_current_price'],
                    'product_sku_current_purchase_price' => $v[0]['product_sku_current_purchase_price'],
                    'product_sku_sku' => $v[0]['product_sku_sku'],
                    'product_sku_name' => $v[0]['product_sku_name'],
                    'product_sku_available' => $v[0]['product_sku_available'],
                    'product_sku_id' => $k,
                    'product_name' => $v[0]['product_name'],
                    'product_status' => $v[0]['product_status'],
                    'product_id' => $v[0]['product_id'],
                    'supplier_id' => $v[0]['supplier_id'],
                    'supplier_sku_id' => $v[0]['selected_supplier_sku_id'],
                    'justrelated' => $v[0]['justrelated'],
                    'ignore' => $v[0]['ignore'],
                    'markup_id' => $v[0]['markup_id'],
                    'markup_name' => $v[0]['markup_name'],
                    'markup_type' => $v[0]['markup_type'],
                ];
                foreach ($v as $ss) {
                    $result[$k]['supplier_skus'][$ss['supplier_sku_alternative_id']] = [
                        'supplier_sku_id' => $ss['supplier_sku_alternative_id'],
                        'supplier_name' => $ss['supplier_name'],
                        'supplier_id' => $ss['supplier_id'],
                        'import_id' => $ss['import_id'],
                        'supplier_sku_article' => $ss['supplier_sku_article'],
                        'product_sku_purchase_price' => $ss['product_sku_purchase_price'],
                        'product_sku_price' => $ss['product_sku_price'],
                        'product_sku_count' => $ss['product_sku_count'],
                        'selected' => $v[0]['selected_supplier_sku_id'] == $ss['supplier_sku_alternative_id'] ? 1 : 0,
                        'markup_id' => $ss['supplier_sku_markup_id'],
                        'markup_type' => $ss['supplier_sku_markup_type'],
                        'markup_name' => $ss['supplier_sku_markup_name'],
                    ];
                }
                $result[$k]['supplier_skus_count'] = count($result[$k]['supplier_skus']);
            }
        }

        return $result;
    }

    public function getImportLogOutSkus(
        $id,
        $start = 0,
        $limit = 50,
        $search = null,
        $filters = [],
        &$total_rows = null
    ) {
        if (!$id) {
            return false;
        }

        $search_sql = '';
        if ($search) {
            $collate = shopKmsuppliersPlugin::getImportSettings()->getMysqlCollate();

            $search_sql = "AND CONCAT(IF(sss.article IS NULL, '', sss.article), ' ', sps.name, ' ', sp.name, ' ', sps.sku) LIKE '%" . $this->escape(
                    $search,
                    'like'
                ) . "%' collate $collate";
//            $search_sql = "AND CONCAT(IF(skus.article IS NULL, '', skus.article), ' ', IF(pdcts.name IS NULL, '', pdcts.name) , ' ', IF(pskus.name IS NULL, '', pskus.name), ' ', IF(pskus.sku IS NULL, '', pskus.sku)) LIKE '%" . $this->escape($search, 'like') . "%' collate utf8_general_ci";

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

        // Count total number of rows
        $total_rows_sql = '';
        if ($total_rows) {
            $total_rows_sql = 'SQL_CALC_FOUND_ROWS';
        }

        $filter_sql = $this->getFiltersSql($filters);

        $q = "SELECT {$total_rows_sql}
            sps.id shop_sku_id
          FROM {$this->table} sil
          LEFT JOIN shop_kmsuppliers_import_skus ssis ON ssis.product_sku_id = sil.product_sku_id AND ssis.import_id = i:iid
          LEFT JOIN shop_kmsuppliers_sku sss ON sss.product_sku_id = sil.product_sku_id
          LEFT JOIN shop_product_skus sps ON sps.id = sil.product_sku_id
          LEFT JOIN shop_product sp ON sp.id = sps.product_id
          WHERE
            sil.import_id = i:iid
            AND sil.supplier_sku_id = 0
            {$search_sql}
            {$filter_sql['where']}
            GROUP BY sps.id
            {$filter_sql['having']}
            {$limit_sql}";

        $shop_sku_ids = $this->query($q, ['iid' => $id])->fetchAll('shop_sku_id', 1);
        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        $result = [];
        if ($shop_sku_ids) {
            $q = "SELECT
              sil.import_id import_id,
              sp.id product_id,
              sp.name product_name,
              sil.current_status product_status,
              sps.id product_sku_id,
              sps.name product_sku_name,
              sps.sku product_sku_sku,
              sil.current_available product_sku_available,
              sil.current_purchase_price product_sku_current_purchase_price,
              sil.current_price product_sku_current_price,
              sil.current_count product_sku_current_count,
              sil.current_counts product_sku_current_counts,
              sil.justrelated justrelated,
              sil.ignore 'ignore',
              sss.article supplier_sku_article,
              sss.id supplier_sku_id,
              ss.name supplier_name,
              ss.id supplier_id
        FROM {$this->table} sil
        LEFT JOIN shop_kmsuppliers_sku sss ON sss.product_sku_id = sil.product_sku_id
        LEFT JOIN shop_kmsuppliers_supplier ss ON ss.id = sss.supplier_id
        LEFT JOIN shop_product_skus sps ON sps.id = sil.product_sku_id
        LEFT JOIN shop_product sp ON sp.id = sps.product_id
        WHERE
          sil.import_id = i:iid
          AND sil.product_sku_id IN (i:shop_sku_ids)
        ORDER BY sil.justrelated DESC, sp.id ASC";

            $result = $this->query($q, [
                'iid' => $id,
                'shop_sku_ids' => array_keys($shop_sku_ids),
            ])->fetchAll('product_sku_id', 2);

            foreach ($result as $k => $v) {
                $result[$k] = [
                    'import_id' => $v[0]['import_id'],
                    'product_id' => $v[0]['product_id'],
                    'product_name' => $v[0]['product_name'],
                    'product_status' => $v[0]['product_status'],
                    'product_sku_sku' => $v[0]['product_sku_sku'],
                    'product_sku_name' => $v[0]['product_sku_name'],
                    'product_sku_available' => $v[0]['product_sku_available'],
                    'product_sku_id' => $k,
                    'product_sku_current_purchase_price' => $v[0]['product_sku_current_purchase_price'],
                    'product_sku_current_price' => $v[0]['product_sku_current_price'],
                    'product_sku_current_count' => $v[0]['product_sku_current_count'],
                    'product_sku_current_counts' => $v[0]['product_sku_current_counts'],
                    'justrelated' => $v[0]['justrelated'],
                    'ignore' => $v[0]['ignore'],
                ];
                foreach ($v as $ss) {
                    if ($ss['supplier_sku_id']) {
                        $result[$k]['supplier_skus'][$ss['supplier_sku_id']] = [
                            'import_id' => $ss['import_id'],
                            'supplier_id' => $ss['supplier_id'],
                            'supplier_name' => $ss['supplier_name'],
                            'supplier_sku_id' => $ss['supplier_sku_id'],
                            'supplier_sku_article' => $ss['supplier_sku_article'],
                        ];
                    }
                }
            }
        }

        return $result;
    }

    /**
     * @param      $id
     * @param int  $start
     * @param int  $limit
     * @param null $search
     * @param null $total_rows
     *
     * @return array|bool
     */
    public function getSuppliersSkusNotInImport($id, $start = 0, $limit = 50, $search = null, &$total_rows = null)
    {
        if (!$id) {
            return false;
        }
        $search_sql = '';
        if ($search) {
            $collate = shopKmsuppliersPlugin::getImportSettings()->getMysqlCollate();

            $search_sql = "AND CONCAT(IF(skus.article IS NULL, '', skus.article), ' ', IF(pdcts.name IS NULL, '', pdcts.name) , ' ', IF(pskus.name IS NULL, '', pskus.name), ' ', IF(pskus.sku IS NULL, '', pskus.sku)) LIKE '%" . $this->escape(
                    $search,
                    'like'
                ) . "%' collate $collate";
        }

        // Limit
        $limit_sql = '';
        if ($limit) {
            $limit = (int) $limit; // because of sorting we have less then original limit - lets try to return count of rows, that user whants
            if ($start) {
                $limit_sql = "LIMIT {$start}, {$limit}";
            } else {
                $limit_sql = "LIMIT {$limit}";
            }
        }

        // Count total number of rows
        $total_rows_sql = '';
        if ($total_rows) {
            $total_rows_sql = 'SQL_CALC_FOUND_ROWS';
        }

        $q = "SELECT {$total_rows_sql}
              pdcts.id product_id,
              pdcts.name product_name,
              skus.article supplier_sku_article,
              skus.id supplier_sku_id,
              skus.description description,
              skus.exclude exclude,
              sss.id supplier_id,
              sss.name supplier_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.purchase_price product_sku_current_purchase_price,
              pskus.price product_sku_current_price,
              pskus.sku product_sku_sku
        FROM shop_product_skus pskus
        LEFT JOIN {$this->table} ssil ON ssil.product_sku_id = pskus.id AND ssil.import_id = i:iid
        LEFT JOIN shop_kmsuppliers_sku skus ON skus.product_sku_id = pskus.id
        LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
        JOIN shop_product pdcts ON pskus.product_id = pdcts.id
        WHERE
          ssil.product_sku_id IS NULL
          {$search_sql}
        ORDER BY pdcts.id ASC
        {$limit_sql}";

        $result = $this->query($q, ['iid' => $id])->fetchAll('product_sku_id', 2);
        foreach ($result as $k => $v) {
            $result[$k] = [
                'product_id' => $v[0]['product_id'],
                'product_name' => $v[0]['product_name'],
                'product_sku_sku' => $v[0]['product_sku_sku'],
                'product_sku_name' => $v[0]['product_sku_name'],
                'product_sku_id' => $k,
                'product_sku_current_purchase_price' => $v[0]['product_sku_current_purchase_price'],
                'product_sku_current_price' => $v[0]['product_sku_current_price'],
            ];
            foreach ($v as $ss) {
                if ($ss['supplier_sku_id']) {
                    $result[$k]['supplier_skus'][$ss['supplier_sku_id']] = [
                        'supplier_id' => $ss['supplier_id'],
                        'supplier_name' => $ss['supplier_name'],
                        'supplier_sku_id' => $ss['supplier_sku_id'],
                        'supplier_sku_article' => $ss['supplier_sku_article'],
                    ];
                }
            }
        }

        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        return $result;
    }

    /**
     * @param            $import_id
     * @param bool|false $stock_id
     *
     * @return int
     * @deprecated replace by getOutsideImportLogProducts
     *
     */
    public function insertOutsideImportLogSkus($import_id, $stock_id = false)
    {
        $use_stock = "";
        if ($stock_id) {
            $use_stock = "AND ps.stock_id = i:stock_id";
        }
        $q = "INSERT into {$this->table}
                SELECT
                    i:import_id import_id,
                    psk.id product_sku_id,
                    0 supplier_sku_id,
                    NULL markup_rule_id,
                    psk.purchase_price current_purchase_price,
                    psk.price current_price,
                    IF (ps.count IS NULL, psk.count, ps.count) current_counts,
                    0 justrelated,
                    0 'ignore'
                FROM shop_product_skus psk
                LEFT JOIN shop_product pp ON pp.id = psk.product_id
                LEFT JOIN shop_product_stocks ps ON ps.sku_id = psk.id {$use_stock}
                LEFT JOIN {$this->table} ssil ON ssil.product_sku_id = psk.id AND ssil.import_id = i:import_id
                WHERE ssil.supplier_sku_id IS NULL";

        return $this->query($q, ['import_id' => $import_id, 'stock_id' => $stock_id])->affectedRows();
    }

    /**
     * @param            $import_id
     * @param bool|false $stock_id
     *
     * @return array
     */
    public function getOutsideImportLogProducts($import_id, $stock_ids, $offset, $limit)
    {
        $use_stock = '';
        if ($stock_ids) {
            $use_stock = 'AND ps.stock_id IN (i:stock_id)';
        }

        $exclude_set = '';
        if (shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id) {
            $exclude_set = 'AND psk2.product_id NOT IN (SELECT product_id FROM shop_set_products WHERE set_id IN (s:exclude_set))';
        }

        $sql_not_in_import_product_skus_chunk = "SELECT psk2.id product_sku_ids FROM shop_product_skus psk2
                    LEFT JOIN {$this->table} ssil2 ON ssil2.product_sku_id = psk2.id AND ssil2.import_id = i:import_id
                    WHERE 
                      (ssil2.supplier_sku_id IS NULL OR ssil2.supplier_sku_id = 0)
                      {$exclude_set}
                    group by psk2.id
                    ORDER BY psk2.id ASC
                    LIMIT i:start, i:limit";

        $q = "SELECT
                    i:import_id import_id,
                    psk.id product_sku_id,
                    psk.product_id product_id,
                    pp.status current_status,
                    pp.sku_id default_sku_id,
                    psk.purchase_price current_purchase_price,
                    psk.price current_price,
                    psk.available current_available,
                    psk.count current_count,
                    ps.stock_id product_sku_stock_id,
                    ps.count current_counts,
                    sks.id supplier_sku,
                    sks.supplier_id supplier_id,
                    sks.exclude supplier_sku_exclude,
                    sksu.enable supplier_enable,
                    sksu.delete supplier_delete
                FROM shop_product_skus psk
                JOIN (
                    {$sql_not_in_import_product_skus_chunk}
                  ) distinct_skus ON psk.id IN (product_sku_ids)
                LEFT JOIN shop_product pp ON pp.id = psk.product_id
                LEFT JOIN shop_product_stocks ps ON ps.sku_id = psk.id {$use_stock}
                /*LEFT JOIN {$this->table} ssil ON ssil.product_sku_id = psk.id AND ssil.import_id = i:import_id*/
                LEFT JOIN shop_kmsuppliers_sku sks ON sks.product_sku_id = psk.id
                LEFT JOIN shop_kmsuppliers_supplier sksu ON sksu.id = sks.supplier_id";
//                WHERE
//                  (sks.supplier_id IS NOT NULL AND sksu.enable = 1 AND sksu.delete = 0)
//                  OR sks.supplier_id IS NULL";

        $result = [];

        $rows = $this->query($q, [
            'import_id' => $import_id,
            'stock_id' => $stock_ids,
            'start' => $offset,
            'limit' => $limit,
            'exclude_set' => shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id,
        ])->fetchAll();

        foreach ($rows as $row) {
            if ($row['supplier_sku_exclude'] == 1) {
                continue;
            }

            if (!isset($result[$row['product_sku_id']])) {
                $result[$row['product_sku_id']] = $row;
                $result[$row['product_sku_id']]['suppliers'] = [];
                $result[$row['product_sku_id']]['current_counts'] = $stock_ids
                    ? array_fill_keys($stock_ids, null)
                    : [];
            }

            if ($row['supplier_sku'] && !isset($result[$row['product_sku_id']]['suppliers'][$row['supplier_id']])) {
                $result[$row['product_sku_id']]['suppliers'][$row['supplier_id']] = ($row['supplier_enable'] && !$row['supplier_delete']);
            }

            if ($row['product_sku_stock_id'] !== null) {
                $result[$row['product_sku_id']]['current_counts'][$row['product_sku_stock_id']] = $row['current_counts'];
            } else {
                $result[$row['product_sku_id']]['current_counts'] = $stock_ids
                    ? array_fill_keys($stock_ids, $row['current_counts'])
                    : [];
            }
        }

        return $result;
    }

    /**
     * @param            $import_id
     * @param bool|false $stock_id
     *
     * @return array
     */
    public function getOutsideImportLogProducts2($import_id, $stock_ids, $offset, $limit)
    {
        $use_stock = '';
        if ($stock_ids) {
            $use_stock = 'AND ps.stock_id IN (i:stock_id)';
        }

        $exclude_set = '';
        if (shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id) {
            $exclude_set = 'AND psk2.product_id NOT IN (SELECT product_id FROM shop_set_products WHERE set_id IN (s:exclude_set))';
        }
        $result = [];

//        $sql_not_in_import_product_skus_chunk_sql = <<<SQL
//SELECT psk2.id product_sku_ids FROM shop_product_skus psk2
//LEFT JOIN {$this->table} ssil2 ON ssil2.product_sku_id = psk2.id AND ssil2.import_id = i:import_id
//WHERE
//  (ssil2.supplier_sku_id IS NULL OR ssil2.supplier_sku_id = 0)
//  {$exclude_set}
//group by psk2.id
//ORDER BY psk2.id ASC
//LIMIT i:start, i:limit
//SQL;
//
//        $productIds = array_column($this->query($sql_not_in_import_product_skus_chunk_sql, array(
//            'import_id'   => $import_id,
//            'start'       => $offset,
//            'limit'       => $limit,
//            'exclude_set' => shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id,
//        ))->fetchAll(), 'product_sku_ids');

        $sql_not_in_import_product_skus_chunk_sql = <<<SQL
SELECT psk2.id product_sku_ids
FROM shop_product_skus psk2
WHERE NOT EXISTS (
     SELECT 1
     FROM shop_kmsuppliers_import_log ssil2
     WHERE ssil2.product_sku_id = psk2.id
       AND ssil2.import_id = i:import_id
    )
 {$exclude_set}
GROUP BY psk2.id
ORDER BY psk2.id
LIMIT i:start, i:limit
SQL;

        $productIds = array_column(
            $this->query($sql_not_in_import_product_skus_chunk_sql, [
                'import_id' => $import_id,
                'start' => $offset,
                'limit' => $limit,
                'exclude_set' => shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id,
            ])->fetchAll(),
            'product_sku_ids'
        );

        if (!$productIds) {
            return $result;
        }

        $q = <<<SQL
SELECT
    i:import_id import_id,
    psk.id product_sku_id,
    psk.product_id product_id,
    pp.status current_status,
    pp.sku_id default_sku_id,
    psk.purchase_price current_purchase_price,
    psk.price current_price,
    psk.available current_available,
    psk.count current_count,
    ps.stock_id product_sku_stock_id,
    ps.count current_counts,
    sks.id supplier_sku,
    sks.supplier_id supplier_id,
    sks.exclude supplier_sku_exclude,
    sksu.enable supplier_enable,
    sksu.delete supplier_delete
FROM shop_product_skus psk
LEFT JOIN shop_product pp ON pp.id = psk.product_id
LEFT JOIN shop_product_stocks ps ON ps.sku_id = psk.id {$use_stock}
LEFT JOIN shop_kmsuppliers_sku sks ON sks.product_sku_id = psk.id
LEFT JOIN shop_kmsuppliers_supplier sksu ON sksu.id = sks.supplier_id
WHERE psk.id IN (i:product_ids)
SQL;

        $rows = $this->query($q, [
            'import_id' => $import_id,
            'stock_id' => $stock_ids,
            'product_ids' => $productIds,
        ])->fetchAll();

        foreach ($rows as $row) {
            if ($row['supplier_sku_exclude'] == 1) {
                continue;
            }

            if (!isset($result[$row['product_sku_id']])) {
                $result[$row['product_sku_id']] = $row;
                $result[$row['product_sku_id']]['suppliers'] = [];
                $result[$row['product_sku_id']]['current_counts'] = $stock_ids
                    ? array_fill_keys($stock_ids, null)
                    : [];
            }

            if ($row['supplier_sku'] && !isset($result[$row['product_sku_id']]['suppliers'][$row['supplier_id']])) {
                $result[$row['product_sku_id']]['suppliers'][$row['supplier_id']] = ($row['supplier_enable'] && !$row['supplier_delete']);
            }

            if ($row['product_sku_stock_id'] !== null) {
                $result[$row['product_sku_id']]['current_counts'][$row['product_sku_stock_id']] = $row['current_counts'];
            } else {
                $result[$row['product_sku_id']]['current_counts'] = $stock_ids
                    ? array_fill_keys($stock_ids, $row['current_counts'])
                    : [];
            }
        }

        return $result;
    }

    /**
     * @param            $import_id
     * @param bool|false $stock_id
     *
     * @return array
     */
    public function countOutsideImportLogProducts($import_id, $stock_ids = false)
    {
        $use_stock = "";
        if ($stock_ids) {
            $use_stock = "AND ps.stock_id IN (i:stock_id)";
        }
        $exclude_set = "";
        if (shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id) {
            $exclude_set = "AND psk.product_id NOT IN (SELECT product_id FROM shop_set_products WHERE set_id IN (s:exclude_set))";
        }
        $q = "SELECT COUNT(DISTINCT(psk.id)) product_sku_id
                FROM shop_product_skus psk
                LEFT JOIN shop_product pp ON pp.id = psk.product_id
                LEFT JOIN shop_product_stocks ps ON ps.sku_id = psk.id {$use_stock}
                LEFT JOIN {$this->table} ssil ON ssil.product_sku_id = psk.id AND ssil.import_id = i:import_id
                LEFT JOIN shop_kmsuppliers_sku sks ON sks.product_sku_id = psk.id
                WHERE 
                  (ssil.supplier_sku_id IS NULL OR ssil.supplier_sku_id = 0)
                  {$exclude_set}";
        $result = $this->query($q, [
            'import_id' => $import_id,
            'stock_id' => $stock_ids,
            'exclude_set' => shopKmsuppliersPlugin::getImportSettings($import_id)->exclude_set_id,
        ])->fetch();

        return $result ? $result['product_sku_id'] : 0;
    }

    /**
     * @param     $import_id
     * @param     $offset
     * @param int $limit
     *
     * @return array
     */
    public function getSkusForSave($import_id, $offset, $limit = 100, $count_sum = false)
    {
        $q = <<<SQL
SELECT
  concat(ssil.supplier_sku_id,'|',ssil.product_sku_id) hash,
  ssil.import_id import_id,
  sps.product_id product_id,
  ssil.product_sku_id product_sku_id,
  ssil.supplier_sku_id supplier_sku_id,
  ssis.supplier_sku_id supplier_sku_id_import,
  ssil.current_purchase_price current_purchase_price,
  ssil.current_price current_price,
  ssil.current_status current_status,
  ssil.current_available current_available,
  ssil.current_count current_count,
  ssil.current_counts current_counts,
  ssil.current_default current_default,
  ssil.other_fields current_other_fields,
  ssis.purchase_price purchase_price,
  ssis.price price,
  ssis.count count,
  ssis.default_sku default_sku,
  ssis.other_fields other_fields,
  sks.supplier_id supplier_id
FROM {$this->table} ssil
LEFT JOIN shop_kmsuppliers_import_skus ssis ON ssis.supplier_sku_id = ssil.supplier_sku_id AND ssis.import_id = i:iid
LEFT JOIN shop_product_skus sps ON sps.id = ssil.product_sku_id
LEFT JOIN shop_kmsuppliers_sku sks ON sks.id = ssis.supplier_sku_id
LEFT JOIN shop_kmsuppliers_supplier sup ON sup.id = sks.supplier_id
WHERE ssil.import_id = i:iid  AND ssil.ignore = 0
/*ORDER BY ssis.supplier_sku_id IS NOT NULL DESC, ssil.product_sku_id ASC*/
LIMIT i:offset, i:limit
SQL;

        $skus = $this->query($q, [
            'iid' => $import_id,
            'offset' => $offset,
            'limit' => $limit,
        ])->fetchAll('hash');

        if ($count_sum) {
            $skuHashes = array_column($skus, 'hash');

            $q = <<<SQL
SELECT
  concat(ssil.supplier_sku_id,'|',ssil.product_sku_id) hash,  
  ssil.import_id import_id,
  ssil.supplier_sku_id supplier_sku_id,
  ssil.product_sku_id product_sku_id,
  ssis.count count,
  sks.supplier_id supplier_id
FROM shop_kmsuppliers_import_log ssil
LEFT JOIN shop_kmsuppliers_import_skus ssis ON ssis.product_sku_id = ssil.product_sku_id AND ssis.import_id = i:iid
LEFT JOIN shop_kmsuppliers_sku sks ON sks.id = ssis.supplier_sku_id
WHERE ssil.import_id = i:iid
    and concat(ssil.supplier_sku_id,'|',ssil.product_sku_id) in (s:sku_hashes)
SQL;

            $sumCount = $this->query(
                $q,
                [
                    'iid' => $import_id,
                    'sku_hashes' => $skuHashes,
                ]
            )->fetchAll();

            foreach ($sumCount as $sku) {
                $hash = $sku['hash'];
                if (isset($skus[$hash])) {
                    if (!isset($skus[$hash]['count_sum'])) {
                        $skus[$hash]['count_sum'] = [];
                    }

                    $skus[$hash]['count_sum'][$sku['supplier_id']] = $sku['count'];
                }
            }

            unset($sku);
        }

        return $skus;
    }


    /**
     * @param $import_id
     *
     * @return array
     */
    public function countSkusForSave($import_id)
    {
        $q = "SELECT COUNT(ssil.supplier_sku_id) `count`
              FROM {$this->table} ssil
              WHERE ssil.import_id = i:iid  AND ssil.ignore = 0";
        $count = $this->query($q, ['iid' => $import_id])->fetchArray();

        return $count[0];
    }

    public function deleteAllSuppliersSkus($id)
    {
        return $this->query(
            "DELETE i FROM {$this->table} i
                             LEFT JOIN shop_kmsuppliers_sku s ON s.id = i.supplier_sku_id
                             WHERE s.supplier_id = i:supplier_id",
            ['supplier_id' => $id]
        );
    }

    private function getFiltersSql($filters)
    {
        $filter_sqls = [
            'many_suppliers' => 'HAVING COUNT(sil.product_sku_id) > 1',
            'not_equal_prices' => 'AND sil.current_price <> ssis.price',
            'not_equal_purchase_prices' => 'AND sil.current_purchase_price <> ssis.purchase_price',
//            'not_equal_count' => 'AND IFNULL(sil.current_count, 0) <> IFNULL(ssis.count, 0)',
            'zero_status' => 'AND sil.current_status = 0',
            'zero_available' => 'AND sil.current_available = 0',
            'not_zero_status' => 'AND sil.current_status <> 0',
            'not_zero_available' => 'AND sil.current_available <> 0',
        ];
        $filter_sql = [
            'where' => [],
            'having' => [],
        ];
        if (is_array($filters)) {
            foreach ($filters as $filter => $filter_type) {
                $filter_sql[$filter_type][] = $filter_sqls[$filter];
            }
        }
        $filter_sql['where'] = implode(' ', $filter_sql['where']);
        $filter_sql['having'] = implode(' ', $filter_sql['having']);

        return $filter_sql;
    }

    public function getLastImportInfo($product_sku_id)
    {
        $sql = <<<SQL
SELECT 
    skil.import_id import_id,
    skil.supplier_sku_id supplier_sku_id,
    ski2.create_datetime create_datetime,
    sksup.id supplier_id,
    sksup.name supplier_name,
    sps.id sku_id,
    sps.name sku_name,
    sps.sku sku_sku, 
    skis.*
  FROM shop_kmsuppliers_import_log skil
  JOIN (SELECT
          ski.id ski_id,
          ski.create_datetime create_datetime
          /*, skis.**/
        FROM shop_kmsuppliers_import ski
        RIGHT JOIN shop_kmsuppliers_import_skus skis ON skis.import_id = ski.id AND skis.product_sku_id = i:id 
        /*WHERE ski.status = i:status*/ 
        ORDER BY id DESC
        LIMIT 1) ski2 ON skil.import_id = ski_id
  JOIN shop_kmsuppliers_import_skus skis ON skis.import_id = skil.import_id AND skis.product_sku_id = i:id 
  RIGHT JOIN shop_kmsuppliers_sku sks ON sks.id = skis.supplier_sku_id
  RIGHT JOIN shop_kmsuppliers_supplier sksup ON sksup.id = sks.supplier_id
  RIGHT JOIN shop_product_skus sps ON sps.id = skis.product_sku_id
  WHERE skil.product_sku_id = i:id
SQL;
        $skus = $this->query($sql, [
            'id' => $product_sku_id,
            'status' => shopKmsuppliersPluginImportModel::STATUS_SAVED,
        ])->fetchAll('supplier_id');

        return $skus;
    }
}
