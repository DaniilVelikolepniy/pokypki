<?php

class shopKmsuppliersPluginImportHistoryModel extends shopKmsuppliersPluginModel
{
    protected $table = 'shop_kmsuppliers_import_history';

    public function addFromCurrentImport($import_id)
    {
        $this->exec("INSERT INTO {$this->table} (import_id, supplier_sku_id, `row`, other_fields, count, price)
                    SELECT i:import_id, ks.id, kic.row, kic.other_fields, kic.count, kic.price
                    FROM shop_kmsuppliers_import_current kic
                    JOIN shop_kmsuppliers_sku ks ON ks.article = kic.article AND ks.supplier_id = kic.supplier_id",
            array('import_id' => $import_id));
    }
}
