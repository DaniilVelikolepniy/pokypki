<?php

class shopKmsuppliersPluginBackendProductListener
{
    /**
     * @var string
     */
    private $path;

    /**
     * @param shopProduct $params
     */
    public function handle($params)
    {
        if (!shopKmsuppliersPlugin::getInstance()->getRights('suppliers_show_info')) {
            return [];
        }

        $type = shopKmsuppliersPlugin::getInstance()->getSettings('show_on_product_sidebar');
        $this->path = wa()->getAppPath('plugins/' . shopKmsuppliersPlugin::ID, 'shop');
        switch ($type) {
            case 'simple':
                return $this->simpleBackendProduct($params['data']);

            case 'extended':
                return $this->extendedBackendProduct($params['data']);
        }

        return [];
    }

    private function simpleBackendProduct($product): array
    {
        $suppliers = (new shopKmsuppliersPluginInformation())->getSupplierInfoByProductId($product['id']);

        $view = wa()->getView();
        $view->assign('kmsuppliers_suppliers', $suppliers);
        $html = $view->fetch($this->path . '/templates/include/product.toolbar_section.html');

        return [
            'toolbar_section' => $html,
        ];
    }

    private function extendedBackendProduct($product): array
    {
        $sku_data = (new shopKmsuppliersPluginInformation())->getSkuByProductId($product['id']);

        $view = wa()->getView();
        $view->assign('kmsuppliers_skus', $sku_data);
        $html = $view->fetch($this->path . '/templates/include/product.toolbar_section.extended.html');

        return [
            'toolbar_section' => $html,
        ];
    }
}
