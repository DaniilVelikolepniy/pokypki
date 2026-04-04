<?php


class shopSetbcPluginConditionPrioritysort extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        if (shopSetbcPluginHelper::checkInstallPlugin('prioritysort')) {
            $this->condition_collection->addWhere('(p.priority' . $condition['cond'] . $this->escapeData($condition['value']) . ')');
        } else {
            $this->condition_collection->addWhere('p.id=0');
            waLog::log(sprintf(shopSetbcPluginTextHelper::PLUGIN_NOT_INSTALLED, $rule['name']), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
        }
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $html = '';
        if (!shopSetbcPluginHelper::checkInstallPlugin('prioritysort')) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['control_type'] = 'SetbcWarning';
            $params['message'] = sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, 'prioritysort');
            $params['class'] = 'small';
            $params['break'] = true;
            $html = waHtmlControl::getControl('SetbcWarning', 'warning', $params);
        }
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        if (shopSetbcPluginHelper::checkInstallPlugin('prioritysort')) {
            waHtmlControl::registerControl('SetbcNumber', array(
                'shopSetbcPluginHtmlControl',
                'getNumberInputHtmlControl'
            ));
            $params['control_type'] = 'SetbcNumber';
        } else {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['control_type'] = 'SetbcWarning';
            $params['message'] = sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, 'prioritysort');
            $params['class'] = 'small';
            $params['break'] = true;
        }
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
            array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
            array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
        );
    }
}