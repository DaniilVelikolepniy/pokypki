<?php


class shopSetbcPluginActionStatus extends shopSetbcPluginAction
{
    protected function apply($action)
    {
        $model_product = new shopProductModel();
        $model_product->updateByField(array(
            'id' => $this->product_ids
        ), array(
            'status' => $action['value']
        ));
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        $params['options'] = $values = array(
            array('value' => 1, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_ENABLED),
            array('value' => 0, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_DISABLE),
        );
        $shop = wa()->getAppInfo();
        if (version_compare($shop['version'], '8.14', '>=')) {
            $params['options'][] = ['value' => -1, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_HIDDEN];
        }
        $params['control_type'] = waHtmlControl::SELECT;
    }
}