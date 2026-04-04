<?php

class shopSetbcPluginActionSkuAvailable extends shopSetbcPluginAction
{
    protected function apply($action)
    {
        switch ($action['sku_type']) {
            case 'main':
                $field = 'id';
                $ids = array_keys((new shopProductModel())->where('id in(?)', $this->product_ids)->select('sku_id')->fetchAll('sku_id'));
                break;
            case 'all':
                $field = 'product_id';
                $ids = $this->product_ids;
                break;
        }
        $model = new shopProductSkusModel();
        $model_product = new shopProductModel();
        $model->updateByField($field, $ids, ['available' => $action['value']]);
        foreach ($this->product_ids as $product_id) {
            $model_product->correct($product_id);
        }

    }

    protected function getPreHtmlControl($action, &$params)
    {
        $html = '<span class="small">' . shopSetbcPluginTextHelper::TEXT_SET . ' ' . shopSetbcPluginTextHelper::TEXT_FOR . ' </span>';
        $data = [
            'options' => array(
                array('value' => 'main', 'title' => shopSetbcPluginTextHelper::OPTION_FOR_SKU_MAIN),
                array('value' => 'all', 'title' => shopSetbcPluginTextHelper::OPTION_FOR_SKU_ALL)
            ),
            'value' => ifset($action['sku_type']),
        ];
        $params = array_merge($params, $data);
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'sku_type'), $params);
        $html .= '<span class="small">' . shopSetbcPluginTextHelper::TEXT_VALUE . ' </span>';
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['options'] = $values = array(
            array('value' => 1, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_AVAILABLE),
            array('value' => 0, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_UNAVAILABLE)
        );
        $params['control_type'] = waHtmlControl::SELECT;
    }
}