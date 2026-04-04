<?php

class shopSeoPluginProdSeoSaveController extends waJsonController
{
    public function execute()
    {
        $state_json = waRequest::post('seo_state');
        $product_id = waRequest::post('product_id');

        if (!$state_json) {
            $this->errors[] = 'Отсутствует SEO состояние.';
            return;
        }

        if (!$product_id) {
            $this->errors[] = 'Отсутствует ID продукта.';
            return;
        }

        $state = json_decode($state_json, true);

        $wa_product_edit = shopSeoContext::getInstance()->getWaProductEdit();
        $wa_product_edit->save($product_id, $state);
        $this->response = ['status' => 'success', 'message' => 'Данные успешно сохранены'];
    }
}
