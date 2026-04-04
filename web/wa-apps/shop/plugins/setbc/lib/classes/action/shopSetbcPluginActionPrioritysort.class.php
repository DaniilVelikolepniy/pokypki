<?php


class shopSetbcPluginActionPrioritysort extends shopSetbcPluginAction
{
    protected function apply($action)
    {
        if (shopSetbcPluginHelper::checkInstallPlugin('prioritysort')) {
            $model_product = new shopProductModel();
            switch ($action['change_type']) {
                case 'set':
                    $model_product->updateById($this->product_ids, array('priority' => $action['value']));
                    break;
                case '+':
                case '-':
                    $set = 'priority=priority' . $action['change_type'] . (int)$action['value'];
                    $query = 'UPDATE ' . $model_product->getTableName() . ' SET ' . $set . ' WHERE id IN(' . shopSetbcPluginHelper::escapeIds($this->product_ids) . ')';
                    $model_product->query($query, $action['change_type'], $action['value']);
                    break;
            }
        } else {
            waLog::log(shopSetbcPluginTextHelper::PLUGIN_NOT_INSTALLED, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
        }
    }

    protected function getPreHtmlControl($action, &$params)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('prioritysort')) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['message'] = sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, 'prioritysort');
            $params['break'] = true;
            return waHtmlControl::getControl('SetbcWarning', 'rule[' . $params['mode'] . 's][' . $params['counter'] . ']' . '[change_type]', $params);
        } else {
            $control_type = waHtmlControl::SELECT;
            $params['options'] = array(
                array('value' => 'set', 'title' => shopSetbcPluginTextHelper::OPTION_ACTION_SET),
                array('value' => '+', 'title' => shopSetbcPluginTextHelper::OPTION_ACTION_PLUS),
                array('value' => '-', 'title' => shopSetbcPluginTextHelper::OPTION_ACTION_MINUS),
            );
            $params['value'] = ifset($action['change_type'], 'set');

            return waHtmlControl::getControl($control_type, 'rule[' . $params['mode'] . 's][' . $params['counter'] . ']' . '[change_type]', $params);
        }
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcNumber', array(
            'shopSetbcPluginHtmlControl',
            'getNumberInputHtmlControl'
        ));
        $params['control_type'] = 'SetbcNumber';
    }
}