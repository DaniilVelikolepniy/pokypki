<?php


class shopSetbcPluginConditionStatus extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $this->condition_collection->addWhere('(p.status=' . $this->escapeData($condition['value']) . ')');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['options'] = array(
            array('value' => 1, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_ENABLED),
            array('value' => 0, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_DISABLE)
        );
        $shop = wa()->getAppInfo();
        if (version_compare($shop['version'], '8.14', '>=')) {
            $params['options'][] = ['value' => -1, 'title' => shopSetbcPluginTextHelper::PRODUCT_STATUS_HIDDEN];
        }
        $params['control_type'] = waHtmlControl::SELECT;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::HIDDEN;
        $params['value'] = '=';
        return false;
    }
}