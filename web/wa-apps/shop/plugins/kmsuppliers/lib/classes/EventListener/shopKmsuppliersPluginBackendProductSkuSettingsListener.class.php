<?php

class shopKmsuppliersPluginBackendProductSkuSettingsListener
{
    public function handle($params)
    {
        if (!shopKmsuppliersPlugin::getInstance()->getRights('suppliers')) {
            return false;
        }

        $ss = new shopKmsuppliersPluginSupplierModel();
        $sm = new shopKmsuppliersPluginSkuModel();

        $view = wa()->getView();

        $sskus = $sm->getByField('product_sku_id', $params['sku_id'], true);
        $suppliers = $ss->getAll('id');

        $view->assign('km_sskus', $sskus);
        $view->assign('shopskuid', $params['sku_id']);
        $view->assign('km_suppliers', $suppliers);
        $path = wa()->getAppPath('plugins/' . shopKmsuppliersPlugin::ID, 'shop');
        $html = $view->fetch($path . '/templates/include/productSkuSettings.html');

        return $html;
    }
}
