<?php

class shopSeoPluginProdSeoAction extends waViewAction
{
    public function execute()
    {
        $product_id = waRequest::param('id', '', waRequest::TYPE_STRING);
        shopProdGeneralAction::createEmptyProduct($product_id);
        $product = new shopProduct($product_id);

        $wa_product_edit = shopSeoContext::getInstance()->getWaProductEdit();
        $state = $wa_product_edit->getState($product['id']);
        $this->view->assign('html', $wa_product_edit->render($state));
        $this->view->assign('product_id', $product_id);

        if (!$product['id']) {
            $this->setTemplate('templates/actions/prod/includes/deleted_product.html');
            $this->setLayout(new shopBackendProductsEditSectionLayout([
                'content_id' => 'seoplugin',
            ]));
            return;
        }

        $this->setLayout(new shopBackendProductsEditSectionLayout([
            'product' => $product,
            'content_id' => 'seoplugin',
        ]));
    }
}
