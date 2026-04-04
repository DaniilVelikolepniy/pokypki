<?php

/**
 * Class shopKmsuppliersPluginImportSkusModel
 * Table stores relations between shop sku and suppliers import data
 */
class shopKmsuppliersPluginImportSkusModel extends waModel
{
    protected $table = 'shop_kmsuppliers_import_skus';

    public function deleteAllSuppliersSkus($id)
    {
        return $this->query(
            "DELETE i FROM {$this->table} i
            LEFT JOIN shop_kmsuppliers_sku s ON s.id = i.supplier_sku_id
            WHERE s.supplier_id = i:supplier_id",
            array('supplier_id' => $id)
        );
    }

    public function getSupplierSkuStat($supplier_sku_id, $supplier_id)
    {
        return $this->query(
            "SELECT 
                kmimport.id import_id,
                kmskus.`purchase_price` purchase_price,
                kmimport.create_datetime created_at,
                kmskus.`price` price,
                kmskus.`count` count
            FROM shop_kmsuppliers_import_skus kmskus
            JOIN `shop_kmsuppliers_import` kmimport ON kmskus.`import_id` = kmimport.id
            JOIN `shop_kmsuppliers_sku` kmsku ON kmskus.`supplier_sku_id` = kmsku.`id`
            JOIN `shop_kmsuppliers_supplier` kmsup ON kmsku.supplier_id = kmsup.id
            WHERE 
              supplier_id = i:supplier_id AND 
              supplier_sku_id = i:supplier_sku_id
            ORDER BY kmimport.id ASC, kmsku.id ASC",
            array('supplier_id' => $supplier_id, 'supplier_sku_id' => $supplier_sku_id)
        )->fetchAll();
    }


    public function getLastImportInfo($supplier_sku_id)
    {
        $skus = $this->query(
            "SELECT 
                skis.import_id import_id,
                skis.supplier_sku_id supplier_sku_id,
                ski.create_datetime create_datetime,
                sksup.id supplier_id,
                sksup.name supplier_name,
                sps.id sku_id,
                sps.name sku_name,
                sps.sku sku_sku, 
                skis.*
              FROM shop_kmsuppliers_import_skus skis
              RIGHT JOIN shop_kmsuppliers_import ski ON ski.id = skis.import_id
              RIGHT JOIN shop_kmsuppliers_sku sks ON sks.id = skis.supplier_sku_id
              RIGHT JOIN shop_kmsuppliers_supplier sksup ON sksup.id = sks.supplier_id
              RIGHT JOIN shop_product_skus sps ON sps.id = skis.product_sku_id
              WHERE skis.supplier_sku_id = i:id
              ORDER BY import_id DESC
              LIMIT 1",
            array(
                'id'     => $supplier_sku_id,
                'status' => shopKmsuppliersPluginImportModel::STATUS_SAVED,
            )
        )->fetchAssoc();

        return $skus;
    }
}
