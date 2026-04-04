<?php

class shopKmsuppliersPluginSupplierModel extends waModel
{
    protected $table = 'shop_kmsuppliers_supplier';

    private $_enabled_suppliers;

    public function getSettings($id)
    {
        if ($id) {
            if ($supplier = $this->getById($id)) {
                return unserialize($supplier['settings'], ['allowed_classes' => false]);
            }
        }

        return false;
    }

    public function extendSuppliers($suppliers)
    {
        if (!$suppliers) {
            return array();
        }

        $return_one = false;
        if (isset($suppliers['id'])) {
            $return_one = true;
            $suppliers = array($suppliers);
        }

        foreach ($suppliers as $id => $supplier) {
            $suppliers[$id]['data'] = json_decode($supplier['data'], 1);
            $suppliers[$id]['settings'] = unserialize($supplier['settings'], ['allowed_classes' => false]);
            $suppliers[$id]['discounts'] = unserialize($supplier['discounts'], ['allowed_classes' => false]);
            $suppliers[$id]['expire'] = false;
            if (!empty($suppliers[$id]['settings']['advanced']['expire_in']) && !empty($suppliers[$id]['data']['last_upload_date'])) {
                $expire_in = abs((int)$suppliers[$id]['settings']['advanced']['expire_in']);
                if (time() > strtotime("+$expire_in day", strtotime($suppliers[$id]['data']['last_upload_date']))) {
                    $suppliers[$id]['expire'] = true;
                }
            }
        }

        return $return_one ? reset($suppliers) : $suppliers;
    }

    public function getEnabled()
    {
        if ($this->_enabled_suppliers === null) {
            $this->_enabled_suppliers = $this->query(
                "SELECT * FROM {$this->table} WHERE enable > 0 AND `delete` = 0 ORDER BY `order` ASC, id ASC"
            )->fetchAll('id');
            $this->_enabled_suppliers = $this->extendSuppliers($this->_enabled_suppliers);
        }

        return $this->_enabled_suppliers;
    }

    public function getNotDeleted()
    {
        $result = $this->query("SELECT * FROM {$this->table} WHERE `delete` = 0 ORDER BY `order` ASC, id ASC")->fetchAll('id');

        return $this->extendSuppliers($result);
    }

    public function getByProductId($product_id)
    {
        return $this->query(
            "SELECT 
                s.id supplier_sku_id, 
                s.id sku_id, 
                sup.id supplier_id,
                sup.name supplier_name
            FROM shop_kmsuppliers_sku s
            JOIN shop_kmsuppliers_supplier sup ON sup.id = s.supplier_id
            JOIN shop_product_skus ssk ON ssk.id = s.product_sku_id
            WHERE ssk.product_id = i:product_id AND sup.enable > 0 AND sup.delete = 0",
            array('product_id' => $product_id)
        )->fetchAll('supplier_id');
    }

    public function getSkuByProductId($product_id)
    {
        return $this->query(
            "SELECT 
                s.id supplier_sku_id, 
                s.id sku_id, 
                sup.id supplier_id,
                sup.name supplier_name,
                ssk.id product_sku_id,
                ssk.name product_sku_name,
                ssk.sku product_sku_sku,
                ssk.purchase_price product_sku_purchase,
                ssk.price product_sku_price
            FROM shop_kmsuppliers_sku s
            JOIN shop_kmsuppliers_supplier sup ON sup.id = s.supplier_id
            JOIN shop_product_skus ssk ON ssk.id = s.product_sku_id
            WHERE ssk.product_id = i:product_id AND sup.enable > 0 AND sup.delete = 0",
            array('product_id' => $product_id)
        )->fetchAll('product_sku_id', 2);
    }

    public function getAllSuppliers($start = 0, $limit = 10, &$total_rows)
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
                s.*,
                count(s.id) total_sku
            FROM {$this->table} s
            LEFT JOIN shop_kmsuppliers_sku sku ON sku.supplier_id = s.id
            GROUP BY s.id
            ORDER BY `order` ASC, id ASC
            {$limit_sql}";
        $result = $this->query($q)->fetchAll('id');
        foreach ($result as $id => $supplier) {
            $result[$id]['settings'] = unserialize($supplier['settings'], ['allowed_classes' => false]);
            $result[$id]['discounts'] = unserialize($supplier['discounts'], ['allowed_classes' => false]);
            $result[$id]['data'] = json_decode($supplier['data'], 1);
        }
        if ($total_rows) {
            $total_rows = $this->query('SELECT FOUND_ROWS()')->fetchField();
        }

        return $result;
    }

    public function getRemoteSuppliers()
    {
        $remote_suppliers = array();
        foreach ($this->getEnabled() as $i => $supplier) {
            if (!empty($supplier['settings']['url'])) {
                $remote_suppliers[$i] = $supplier;
            }
        }

        return $remote_suppliers;
    }


    /**
     * @return array
     */
    public function getSuppliersInCurrentImport()
    {
        $q = "SELECT * FROM {$this->table} WHERE id IN (SELECT DISTINCT (supplier_id) FROM shop_kmsuppliers_import_current)";

        $suppliers = $this->query($q)->fetchAll('id');

        return $this->extendSuppliers($suppliers);
    }
}
