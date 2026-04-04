<?php

class shopKmsuppliersPluginSkuSelectController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $product = new shopProduct(waRequest::post('id', 0, waRequest::TYPE_INT));
        $sid = waRequest::post('sid', 0, waRequest::TYPE_INT);
        if (!$product->id) {
//            $this->errors = 'no product with such id';
            $this->errors = 'Нет продукта с таким идентификтором';
        } else {
            $model = new shopKmsuppliersPluginSkuModel();
            $product_skus_ids = array_keys($product->skus);
            $binded_product_skus = $model->query(
                "SELECT product_sku_id FROM shop_kmsuppliers_sku WHERE product_sku_id IN (i:product_sku_id) AND supplier_id = i:sid",
                array('product_sku_id' => $product_skus_ids, 'sid' => $sid)
            )->fetchAll('product_sku_id');
            $binded_product_skus = array_keys($binded_product_skus);
            $product_skus = array();
            foreach ($product->skus as $sku) {
                if (!in_array($sku['id'], $binded_product_skus)) {
                    $product_skus[$sku['id']] = $sku;
                }
            }
            $this->response = array(
                'product'    => $product->name,
                'product_id' => $product->id,
                'skus'       => $product_skus ?: 0,
                'count'      => count($product_skus),
            );
        }
    }
}
