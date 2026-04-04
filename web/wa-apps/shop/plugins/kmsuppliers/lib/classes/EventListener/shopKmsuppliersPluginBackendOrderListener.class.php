<?php

class shopKmsuppliersPluginBackendOrderListener
{
    /**
     * @var string
     */
    private $path;

    public function handle($params)
    {
        if (!shopKmsuppliersPlugin::getInstance()->getRights('suppliers_show_info')) {
            return [];
        }

        $type = shopKmsuppliersPlugin::getInstance()->getSettings('show_on_order_sidebar');
        $this->path = wa()->getAppPath('plugins/' . shopKmsuppliersPlugin::ID, 'shop');

        switch ($type) {
            case 'simple':
                return $this->simpleBackendOrder($params);

            case 'extended':
                return $this->extendedBackendOrder($params);
        }

        return [];
    }

    private function simpleBackendOrder($params): array
    {
        $info = new shopKmsuppliersPluginInformation();

        $suppliersData = [];
        foreach ($params['items'] as $cartItem) {
            foreach ($info->getSupplierInfoByProductId($cartItem['product_id']) as $supplierDatum) {
                $suppliersData[$supplierDatum['supplier_id']] = $supplierDatum;
            }
        }

        $view = wa()->getView();
        $view->assign('kmsuppliers_suppliers', $suppliersData);
        $html = $view->fetch($this->path . '/templates/include/product.toolbar_section.html');

        return [
            'aux_info' => $html,
        ];
    }

    private function extendedBackendOrder($params): array
    {
        $info = new shopKmsuppliersPluginInformation();

        $skuData = [];
        foreach ($params['items'] as $cartItem) {
            foreach ($info->getSkuByProductId($cartItem['product_id']) as $productSkuId => $skuDatum) {
                if ($cartItem['sku_id'] == $productSkuId) {
                    $skuData[$skuDatum['id']] = $skuDatum;
                }
            }
        }

        $view = wa()->getView();
        $view->assign('kmsuppliers_skus', $skuData);
        $html = $view->fetch($this->path . '/templates/include/product.toolbar_section.extended.html');

        return [
            'aux_info' => $html,
        ];
    }
}
