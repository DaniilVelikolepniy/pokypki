<?php

class shopSetbcPluginConditionSet extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        try {
            $this->conditionClassifiers($condition);
        } catch (Exception $e) {

        }
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $params['control_type'] = 'SetbcMultiValue';
        if ($params['disabled']) {
            $params['additionals'][] = 'disabled';
        }
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_CONTAINED),
            array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_CONTAINED),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
        );
    }

    public static function getValues()
    {
        $model_set = new shopSetModel();
        $sets = $model_set->getAll();
        foreach ($sets as $set) {
            if ($set['type']) {
                continue;
            }
            $values[] = array(
                'value' => $set['id'],
                'title' => $set['name']
            );
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }
}