<?php

/**
 * Class shopKmsuppliersPluginSupplierAddProductDialogAction
 */
class shopKmsuppliersPluginSupplierAddProductDialogAction extends shopKmsuppliersPluginSupplierAddProductsDialogAction
{
    public function execute()
    {
        $sku_id = waRequest::get('ids', false);
        if (!$sku_id) {
            return;
        }
        $sku_id = explode(',', $sku_id);
        $ss = new shopKmsuppliersPluginSkuModel();
        $skus = $ss->getByField(
            [
                'id'             => $sku_id,
                'product_sku_id' => 0,
            ],
            true
        );

        if (!$skus) {
            return;
        }

        $firstSku = reset($skus);
        $productData = [
            'name'        => $firstSku['article'],
            'description' => $firstSku['description'],
            'skus'        => [],
        ];

        $this->view->assign(
            array_merge(
                compact(
                    'productData',
                    'skus'
                ),
                $this->getVars()
            )
        );
    }
}
