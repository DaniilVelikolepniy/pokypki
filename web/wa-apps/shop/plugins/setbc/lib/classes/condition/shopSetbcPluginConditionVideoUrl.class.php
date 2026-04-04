<?php


class shopSetbcPluginConditionVideoUrl extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $condition['cond'] == 'EMPTY' ? $sql_condition = ' IS NULL ' : $sql_condition = ' IS NOT NULL ';
        $this->condition_collection->addWhere('(p.video_url' . $sql_condition . ')');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::HIDDEN;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_PRESENT),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_PRESENT)
        );
    }
}