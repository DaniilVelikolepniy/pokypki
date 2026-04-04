<?php


class shopSetbcPluginActionPrice extends shopSetbcPluginAction
{
    protected function apply($action)
    {
        $model_sku = new shopProductSkusModel();
        foreach ($this->product_ids as $product_id) {
            $product = new shopProduct($product_id);
            $skus = $product->getSkus();
            $new_skus = array();
            foreach ($skus as $sku_id => $sku) {
                if ($action['change_type'] == 'percent') {
                    $delta = $sku[$action['price_from']] * $action['value'] / 100;
                } else {
                    $delta = $action['value'];
                }
                if ($action['factor'] == '+') {
                    $new_price = $sku[$action['price_from']] + $delta;
                } else {
                    $new_price = $sku[$action['price_from']] - $delta;
                }
                if ($new_price < 0) {
                    continue;
                }
                $new_skus[$sku_id] = array(
                    $action['price_set'] => $this->checkRound($new_price, $action['rounding'], isset($action['up_only'])),
                    'available' => $sku['available']
                );
            }
            $model_sku->setData($product, $new_skus);
        }
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcPriceSet', array(
            'shopSetbcPluginHtmlControl',
            'getPriceSetHtmlControl'
        ));
        $params['action'] = $action;
        $params['control_type'] = 'SetbcPriceSet';
        $params['control_name'] = 'rule[' . $params['mode'] . 's][' . $params['counter'] . ']';
    }
}