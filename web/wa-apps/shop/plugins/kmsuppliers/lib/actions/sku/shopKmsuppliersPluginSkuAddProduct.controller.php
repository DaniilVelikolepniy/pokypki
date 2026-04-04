<?php

/**
 * Class shopKmsuppliersPluginSkuAddProductController
 */
class shopKmsuppliersPluginSkuAddProductController extends shopKmsuppliersPluginBaseJsonController
{
    public function execute()
    {
        $productData = waRequest::post('product', false);
        if (empty($productData)) {
            $this->setError('Нет данных');

            return;
        }

        $sku_id = array_column($productData['skus'], 'supplier_sku_id');
        $ss = new shopKmsuppliersPluginSkuModel();
        $skus = $ss->getByField(
            [
                'id'             => $sku_id,
                'product_sku_id' => 0,
            ],
            true
        );

        if (empty($skus)) {
            $this->setError('Нет артикулов поставщиков');

            return;
        }

        $firstSku = reset($skus);
        $supplierId = $firstSku['supplier_id'];

        if (empty($productData['url'])) {
            $productData['url'] = shopHelper::genUniqueUrl($productData['name'], new shopProductModel());
        }
        $productData['status'] = 0;

        shopKmsuppliersPlugin::getInstance()->saveSettings(
            [
                'prev_category_ids' => $productData['categories'],
                'prev_type_id'      => $productData['type_id'],
                'prev_set_ids'      => $productData['sets'],
            ]
        );

        $product = new shopProduct();
        if ($product->save($productData)) {
            foreach ($product->skus as $product_sku) {
                $ss->updateByField(
                    [
                        'supplier_id' => $supplierId,
                        'article'     => $product_sku['sku'],
                    ],
                    [
                        'product_sku_id' => $product_sku['id'],
                        'last_update'    => date('Y-m-d H:i:s'),
                        'user_id'        => wa()->getUser()->getId(),
                    ]
                );
            }
        } else {
            $this->errors = 'Ошибка добавления товара';
        }
    }
}
