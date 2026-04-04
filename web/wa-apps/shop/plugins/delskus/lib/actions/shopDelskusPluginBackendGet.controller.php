<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */
class shopDelskusPluginBackendGetController extends waJsonController {

    public function execute() {
        $data = waRequest::post();
        $product_id = $data['product_id'];
        $product = new shopProduct($product_id);
        $skus_model = new shopProductSkusModel();
        $skus = $skus_model->getData($product);
        $skus_returned = array();
        foreach ($product['skus'] as $id=>$sku){
            if ($sku['id'] == $product['sku_id']) continue; //если дефолтный артикул изменится до нажатия кнопки удалить - сделаем такую же провреку при удалении.
            $skus_returned[$sku['id']] = array(
                'id' => $sku['id'],
                'virtual' => $sku['virtual'],
                'name' => htmlspecialchars($sku['name']),
                'price' => shop_currency($sku['price'], $product['currency']),
                'count' => $sku['count'],
                'sku' => $sku['sku']
                );
        }
        //$skus = json_encode($skus);
        $this->response['skus'] = $skus_returned;

        if (!waRequest::isXMLHttpRequest()) {
            $this->redirect(waRequest::server('HTTP_REFERER'));
        }
    }
}
