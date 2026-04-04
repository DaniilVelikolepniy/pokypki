<?php


class shopSetbcPluginConditionDatetime extends shopSetbcPluginCondition
{
    private $field;

    protected function check($condition)
    {
        $condition['value'] = $this->escapeData($condition['value']);
        if ($condition['cond'] == 'last') {
            $sql = '(p.' . $this->field . '<"' . date('Y-m-d', strtotime("+1 day")) . '" AND p.' . $this->field . '>="' . date('Y-m-d', time() - 86400 * $condition['value']) . '")';
            $this->condition_collection->addWhere($sql);
        } elseif ($condition['cond'] == 'before_last') {
            $sql = '(p.' . $this->field . '<="' . date('Y-m-d', time() - 86400 * $condition['value']) . '")';
            $this->condition_collection->addWhere($sql);
        } elseif ($condition['cond'] == '=') {
            $this->condition_collection->addWhere('(p.' . $this->field . '>"' . $condition['value'] . '" AND p.' . $this->field . '<"' . date('Y-m-d', strtotime($condition['value']) + 86400) . '")');
        } else {
            $this->condition_collection->addWhere('p.' . $this->field . $condition['cond'] . '"' . $condition['value'] . '"');
        }
    }

    protected function checkDatetimeEdit($condition)
    {
        $this->field = 'edit_datetime';
        $this->check($condition);
    }

    protected function checkDatetimeCreate($condition)
    {
        $this->field = 'create_datetime';
        $this->check($condition);
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['condition'] = $condition;
        waHtmlControl::registerControl('SetbcDate', array(
            'shopSetbcPluginHtmlControl',
            'getDateHtmlControl'
        ));
        $params['control_type'] = 'SetbcDate';
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        $params['class'] = 'setbc-rule-condition-cond-date';
        return array(
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EXACTLY),
            array('value' => '>=', 'title' => shopSetbcPluginTextHelper::OPTION_AFTER),
            array('value' => '<=', 'title' => shopSetbcPluginTextHelper::OPTION_BEFORE),
            array('value' => 'last', 'title' => shopSetbcPluginTextHelper::OPTION_LASTDAYS),
            array('value' => 'before_last', 'title' => shopSetbcPluginTextHelper::OPTION_BEFORE_LASTDAYS),
        );
    }

}