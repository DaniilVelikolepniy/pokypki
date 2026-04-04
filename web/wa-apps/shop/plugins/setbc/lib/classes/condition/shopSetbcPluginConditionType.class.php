<?php


class shopSetbcPluginConditionType extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        if ($condition['cond'] == 'EMPTY') {
            $this->condition_collection->addWhere(
                '(p.type_id IS NULL OR p.type_id="")'
            );
        } else {
            $this->condition_collection->addWhere('(p.type_id ' . $condition['cond'] . '"' . $this->escapeData($condition['value']) . '")');
            $this->checkCorrectClassifiersValues('type', explode(',', $condition['value']));
        }
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $model_type = new shopTypeModel();
        $types = $model_type->getAll('id');
        foreach ($types as $type) {
            $values[] = array(
                'value' => $type['id'],
                'title' => $type['name']
            );
        }
        if($values){
            $values = $this->sortArray($values, 'title');
        }
        $values = array_merge(array(array('value' => 'no_value', 'title' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE)), $values);
        $params['options'] = $values;
        $params['control_type'] = waHtmlControl::SELECT;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
        );
    }

    public static function getValues()
    {
        $model_type = new shopTypeModel();
        $types = $model_type->getAll('id');
        foreach ($types as $type) {
            $values[] = array(
                'value' => $type['id'],
                'title' => $type['name']
            );
        }
        if ($values) {
            $values = self::sortArray($values, 'title');
        }
        return array_merge(array(array('value' => 'no_value', 'title' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE)), $values);
    }
}