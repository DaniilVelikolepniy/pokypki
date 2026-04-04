<?php


class shopSetbcPluginConditionTag extends shopSetbcPluginCondition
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
            array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_ASSIGNED),
            array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_ASSIGNED),
            array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
        );
    }

    public static function getValues()
    {
        $model_tag = new shopTagModel();
        $tags = $model_tag->getAll('id');
        foreach ($tags as $tag) {
            $values[] = array(
                'value' => $tag['id'],
                'title' => $tag['name']
            );
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }
}