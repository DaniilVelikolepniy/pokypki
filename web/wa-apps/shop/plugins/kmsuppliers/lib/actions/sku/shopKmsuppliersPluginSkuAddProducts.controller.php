<?php

/**
 * Class shopKmsuppliersPluginSkuAddProductController
 */
class shopKmsuppliersPluginSkuAddProductsController extends shopKmsuppliersPluginBaseJsonController
{
    public function execute()
    {
        $ids = waRequest::post('ids', []);
        $categoryIds = waRequest::post('category_ids', []);
        if (empty($ids) || empty($categoryIds)) {
            $this->setError('Нет данных');

            return;
        }

        $setIds = waRequest::post('set_ids', []);
        $typeId = waRequest::post('type_id', null);

        if (!is_array($categoryIds)) {
            $categoryIds = [$categoryIds];
        }

        if (!is_array($setIds)) {
            $setIds = [$setIds];
        }

        $ss = new shopKmsuppliersPluginSkuModel();
        $skus = $ss->getByField(
            [
                'id'             => $ids,
                'product_sku_id' => 0,
            ],
            true
        );

        if (empty($skus)) {
            $this->setError('Нет артикулов поставщиков');

            return;
        }

        $urlContextModel = new shopProductModel();
        foreach ($skus as $sku) {
            $product = new shopProduct();
            $saved = $product->save(
                [
                    'name'        => $sku['article'],
                    'description' => $sku['description'],
                    'skus'        => [
                        -1 => [
                            'name' => $sku['article'],
                            'sku'  => $sku['article'],
                        ],
                    ],
                    'categories'  => $categoryIds,
                    'sets'        => $setIds,
                    'type_id'     => $typeId,
                    'status'      => 0,
                    'url'         => shopHelper::genUniqueUrl($sku['article'], $urlContextModel),
                ]
            );

            if ($saved) {
                foreach ($product->skus as $product_sku) {
                    $ss->updateByField(
                        [
                            'supplier_id' => $sku['supplier_id'],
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
                $this->setError('Ошиба добавления товара '.$sku['article']);

                break;
            }
        }

        shopKmsuppliersPlugin::getInstance()->saveSettings(
            [
                'prev_category_ids' => $categoryIds,
                'prev_type_id'      => $typeId,
                'prev_set_ids'      => $setIds,
            ]
        );
    }
}
