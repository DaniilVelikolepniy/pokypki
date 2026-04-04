<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 05/05/15
 * Time: 14:39
 */
class shopKmsuppliersPluginImportLogSkuUpdateController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $shop_sku_id = waRequest::post('shop_sku_id');
        $supplier_sku_id = waRequest::post('supplier_sku_id');
        $import_id = waRequest::post('import_id');
        $type = waRequest::post('type');
        $value = waRequest::post('value');

        $sism = new shopKmsuppliersPluginImportSkusModel();
        if ($shop_sku_id && $supplier_sku_id && $import_id) {
            $data = array();
            $formatted = '';
            switch ($type) {
                case 'sku-purchase-price':
                    $v = floatval($value);
                    $data = array('purchase_price' => $v);
                    $formatted = waLocale::format($v);
                    break;
                case 'sku-price':
                    $v = floatval($value);
                    $data = array('price' => $v);
                    $formatted = waLocale::format($v);
                    break;
                case 'sku-count':
                    $v = $value ? intval($value) : null;
                    $data = array('count' => $v);
                    $formatted = $v !== null ? $v : '∞';
                    break;
                case 'sku-available':
                case 'product-status':
                    break;
            }
            if ($data) {
                if ($sism->updateByField(
                    array(
                        'import_id' => $import_id,
                        'product_sku_id' => $shop_sku_id,
                        'supplier_sku_id' => $supplier_sku_id
                    ),
                    $data
                )) {
                    $this->response = $formatted;
                } else {
                    return $this->errors = 'Ошибка обновления';
                }
            }
        } else {
//            return $this->errors = 'error deleting from current import';
            return $this->errors = 'Ошибка исходных данных';
        }
    }
}
