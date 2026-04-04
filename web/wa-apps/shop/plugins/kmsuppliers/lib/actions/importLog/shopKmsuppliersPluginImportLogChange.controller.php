<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 05/05/15
 * Time: 14:39
 */
class shopKmsuppliersPluginImportLogChangeController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $shop_sku_id = waRequest::post('shop_sku_id');
        $supplier_sku_id = waRequest::post('supplier_sku_id');
        $import_id = waRequest::post('import_id');
        $markup_id = waRequest::post('markup_id', 0, waRequest::TYPE_INT);

        $silm = new shopKmsuppliersPluginImportLogModel();
        if ($silm->updateByField(
            array('import_id' => $import_id, 'product_sku_id' => $shop_sku_id),
            array(
                'supplier_sku_id' => $supplier_sku_id,
                'markup_rule_id' => $markup_id
            )
        )
        ) {
            $this->response = 'ok';
        } else {
//            return $this->errors = 'error changing supplier_sku_id in import log';
            return $this->errors = 'Ошибка во время изменения артикула поставщика';
        }
    }
}
