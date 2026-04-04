<?php

/**
 * Class shopKmsuppliersPluginInformation
 */
class shopKmsuppliersPluginInformation
{
    /**
     * @var shopKmsuppliersPluginSupplierModel
     */
    private $supplierModel;

    /**
     * @var shopKmsuppliersPluginImportSkusModel
     */
    private $importSkuModel;

    /**
     * shopKmsuppliersPluginInformation constructor.
     */
    public function __construct()
    {
        $this->supplierModel = new shopKmsuppliersPluginSupplierModel();
        $this->importSkuModel = new shopKmsuppliersPluginImportSkusModel();
    }

    /**
     * @param $productId
     *
     * @return array
     */
    public function getSupplierInfoByProductId($productId)
    {
        return $this->supplierModel->getByProductId($productId);
    }

    /**
     * @param $productId
     *
     * @return array
     */
    public function getSkuByProductId($productId)
    {
        $productSkus = $this->supplierModel->getSkuByProductId($productId);

        $skuData = [];

        foreach ($productSkus as $productSkuId => $supplierSku) {
            foreach ($supplierSku as $sku) {
                if (!isset($skuData[$productSkuId])) {
                    $skuData[$productSkuId] = [
                        'id'        => $productSkuId,
                        'suppliers' => [],
                        'price'     => $sku['product_sku_price'],
                        'purchase'  => $sku['product_sku_purchase'],
                        'name'      => $sku['product_sku_name'],
                        'sku'       => $sku['product_sku_sku'],
                        'sku_id'    => $productSkuId,
                    ];
                }
                $import = $this->importSkuModel->getLastImportInfo($sku['supplier_sku_id']);
                $skuData[$productSkuId]['suppliers'][$sku['supplier_id']] = [
                    'name' => $sku['supplier_name'],
                    'id'   => $sku['supplier_id'],
                ];
                if ($import) {
                    $skuData[$productSkuId]['suppliers'][$sku['supplier_id']] += [
                        'import_id' => $import['import_id'],
                        'time'      => $import['create_datetime'],
                        'purchase'  => (float)$import['purchase_price'],
                        'delta'     => $sku['product_sku_price'] - (float)$import['purchase_price'],
                    ];
                }
            }
        }

        return $skuData;
    }
}
