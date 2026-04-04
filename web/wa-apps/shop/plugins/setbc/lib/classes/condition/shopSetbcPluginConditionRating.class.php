<?php


class shopSetbcPluginConditionRating extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $this->condition_collection->addWhere('(p.rating' . $condition['cond'] . $this->escapeData($condition['value']) . ')');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['options'] = array(
            array('value' => 0, 'title' => 0),
            array('value' => 1, 'title' => 1),
            array('value' => 2, 'title' => 2),
            array('value' => 3, 'title' => 3),
            array('value' => 4, 'title' => 4),
            array('value' => 5, 'title' => 5)
        );
        $params['control_type'] = waHtmlControl::SELECT;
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