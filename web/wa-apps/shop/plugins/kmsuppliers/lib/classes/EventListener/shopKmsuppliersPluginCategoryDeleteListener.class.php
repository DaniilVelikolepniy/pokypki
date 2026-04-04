<?php

class shopKmsuppliersPluginCategoryDeleteListener
{
    public function handleProduct($param)
    {
        $skus = [];
        foreach ($param['ids'] as $id) {
            $prdct = new shopProduct($id);
            $skus = array_merge($skus, array_keys($prdct->skus));
        }

        $this->deleteByProductSkuId($skus);
    }

    public function handleSku($sku)
    {
        $this->deleteByProductSkuId([$sku['id']]);
    }

    /**
     * @param array $skuIds
     */
    private function deleteByProductSkuId(array $skuIds)
    {
        $mrel = new shopKmsuppliersPluginMarkupRelModel();
        $mrel->deleteAllMarkupInfo(shopKmsuppliersPluginMarkupModel::SKU, $skuIds);

        $s = new shopKmsuppliersPluginSkuModel();
        $s->deleteByField('product_sku_id', $skuIds);

        $s = new shopKmsuppliersPluginImportLogModel();
        $s->deleteByField('product_sku_id', $skuIds);

        $s = new shopKmsuppliersPluginImportSkusModel();
        $s->deleteByField('product_sku_id', $skuIds);
    }
}
