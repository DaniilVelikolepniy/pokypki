<?php

class shopKmsuppliersPluginSupplierAutobindsaveController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', false, 'int');

        if (!$id) {
            $this->errors = 'Не передано идентификатора поставщика';
            return;
        }

        $sm = new shopKmsuppliersPluginSupplierModel();
        $supplier = $sm->getById($id);
        if (!$supplier) {
            $this->errors = 'Поставщик не найден';
            return;
        }

        $supplier_sku_ids = waRequest::post('supplier_sku_ids', false);
        $shop_sku_ids = waRequest::post('shop_sku_ids', false);

        $supplier_sku_ids = explode(',', $supplier_sku_ids);
        $shop_sku_ids = explode(',', $shop_sku_ids);
        $csvm = new shopKmsuppliersPluginCsvbindModel();
        if ($supplier_sku_ids && $shop_sku_ids && count($shop_sku_ids) == count($supplier_sku_ids)) {
            $ssm = new shopKmsuppliersPluginSkuModel();
            for ($i = 0, $ids_count = count($supplier_sku_ids); $i < $ids_count; $i++) {
                switch ($shop_sku_ids[$i]) {
                    case -1:
                        $res = $ssm->exclude($supplier_sku_ids[$i], 1);
                        break;
                    case 0:
                        break;
                    default:
                        $res = $ssm->bindShopSku($supplier_sku_ids[$i], $shop_sku_ids[$i]);
                        $csvm->deleteArticle($supplier_sku_ids[$i]);
                }
            }
        }
    }
}
