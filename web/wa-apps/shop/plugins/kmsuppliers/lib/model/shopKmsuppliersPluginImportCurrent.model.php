<?php

/**
 * Class shopKmsuppliersPluginImportCurrentModel
 */
class shopKmsuppliersPluginImportCurrentModel extends shopKmsuppliersPluginModel
{
    protected $table = 'shop_kmsuppliers_import_current';

    /**
     * @return waDbResultDelete|waDbResultInsert|waDbResultReplace|waDbResultSelect|waDbResultUpdate
     */
    public function resetCurrentImport()
    {
        return $this->query("TRUNCATE TABLE $this->table");
    }

    /**
     * @param int  $start
     * @param int  $limit
     * @param null $search
     * @param null $total_rows
     *
     * @return array|waDbResultDelete|waDbResultInsert|waDbResultReplace|waDbResultSelect|waDbResultUpdate
     */
    public function getAllData($start = 0, $limit = 50, $search = null, &$total_rows = null)
    {
        $search_sql = '';
        if ($search) {
            $search_sql = sprintf(
                "AND CONCAT(ifnull(skus.article,''), ' ', ifnull(skus.description,''), ' ', ifnull(skus.other_fields, ''), ' ', ifnull(sss.name, '')) LIKE '%%%s%%' collate %s",
                $this->escape($search, 'like'),
                shopKmsuppliersPlugin::getImportSettings()->getMysqlCollate()
            );
        }

        // Limit
        $limit_sql = '';
        if ($limit) {
            $limit = (int)$limit;
            if ($start) {
                $limit_sql = "LIMIT {$start}, {$limit}";
            } else {
                $limit_sql = "LIMIT {$limit}";
            }
        }

        $q = "SELECT SQL_CALC_FOUND_ROWS skus.*, sss.name supplier_name FROM shop_kmsuppliers_import_current skus 
              LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
              WHERE 1=1 {$search_sql}
              ORDER BY skus.supplier_id
              {$limit_sql}";

        $result = $this->query($q);
        $result = $result->fetchAll();

        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        return $result;
    }

    public function getCountBySupplier()
    {
        return $this->query("
            SELECT supplier_id, COUNT(*) article_count FROM {$this->table}  GROUP BY supplier_id
        ")->fetchAll('supplier_id');
    }
}
