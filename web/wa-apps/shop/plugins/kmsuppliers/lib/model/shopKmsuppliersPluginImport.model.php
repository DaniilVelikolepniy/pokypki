<?php

class shopKmsuppliersPluginImportModel extends waModel
{
    const STATUS_NEW = 0;
    const STATUS_IN_PROGRESS = 1;
    const STATUS_SAVED = 2;
    const STATUS_REVERTED = 3;
    const STATUS_ERROR = 4;
    const STATUS_SAVE_PROCESSING = 5;
    const STATUS_REVERT_PROCESSING = 6;

    protected $table = 'shop_kmsuppliers_import';

    public function getLast($n = 10)
    {
        return $this->query(
            "SELECT
                id,
                name,
                create_datetime,
                status
            FROM {$this->table}
            ORDER BY id DESC
            LIMIT i:limit",
            array('limit' => $n)
        )->fetchAll();
    }

    public function getAllImports($start = 0, $limit = 10, &$total_rows)
    {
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
        // Count total number of rows
        $total_rows_sql = '';
        if ($total_rows) {
            $total_rows_sql = 'SQL_CALC_FOUND_ROWS';
        }
        $q = "SELECT {$total_rows_sql}
                si.id,
                si.status,
                si.name,
                si.create_datetime,
                si.user_id,
                suppliers,
                count(sil.import_id) total_articles
            FROM {$this->table} si
            LEFT JOIN shop_kmsuppliers_import_log sil ON sil.import_id = si.id AND sil.ignore = 0
            GROUP BY si.id
            ORDER BY si.id DESC
            {$limit_sql}";
        $result = $this->query($q)->fetchAll();
        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        return $result;
    }

    /**
     * @param array                         $supplier_ids
     * @param shopKmsuppliersPluginSettings $settings
     *
     * @return int
     */
    public static function createImport($supplier_ids, $settings)
    {
        // start new import
        $im = new shopKmsuppliersPluginImportModel();
        $import_id = $im->insert(
            array(
                'create_datetime' => date('Y-m-d H:i:s'),
                'status'          => shopKmsuppliersPluginImportModel::STATUS_NEW,
                'suppliers'       => serialize($supplier_ids),
                'user_id'         => wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId(),
            )
        );
        $settings->setSettingsId($import_id);

        $detailed_log_filename = !empty($settings['log']) ? '-import-' . $import_id : '';

        $settings->save();

        shopKmsuppliersPluginHelper::log(
            "settings fo current import: " . print_r($settings->getData(), 1),
            $detailed_log_filename
        );

        return $import_id;
    }
}
