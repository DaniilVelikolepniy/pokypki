<?php

class shopSetbcPluginConditionTextFields extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $field = $this->escapeData($condition['text_field']);
        $where = $this->formWhereTextfields(array_merge($condition, ['table_prefix' => 'p', 'field' => $field]));
        $this->condition_collection->addWhere($where);
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $params['value'] = ifset($condition['text_field']);
        $params['options'] = array(
            array('value' => 'name', 'title' => shopSetbcPluginTextHelper::FIELD_NAME),
            array('value' => 'description', 'title' => shopSetbcPluginTextHelper::FIELD_DESCRIPTION),
            array('value' => 'summary', 'title' => shopSetbcPluginTextHelper::FIELD_SUMMARY),
            array('value' => 'meta_description', 'title' => shopSetbcPluginTextHelper::FIELD_METADESCRIPTION),
            array('value' => 'meta_title', 'title' => shopSetbcPluginTextHelper::FIELD_METATITLE),
            array('value' => 'meta_keywords', 'title' => shopSetbcPluginTextHelper::FIELD_METAKEYWORDS),
            array('value' => 'url', 'title' => shopSetbcPluginTextHelper::FIELD_URL)
        );
        return waHtmlControl::getControl(waHtmlControl::SELECT, 'text_field', $params);
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::INPUT;
        $params['class'] = 'long';
        $params['disabled'] = in_array(ifset($condition['cond']), ['EMPTY', 'NOT EMPTY', 'DOUBLE']);
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => '%LIKE%', 'title' => shopSetbcPluginTextHelper::OPTION_TEXT_LIKE),
            array('value' => 'NOT LIKE', 'title' => shopSetbcPluginTextHelper::OPTION_TEXT_LIKE_NOT),
            array('value' => 'LIKE%', 'title' => shopSetbcPluginTextHelper::OPTION_TEXT_LIKE_START),
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY),
            array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
            array('value' => 'DOUBLE', 'title' => shopSetbcPluginTextHelper::OPTION_DOUBLE),
            array('value' => 'REGEXP', 'title' => shopSetbcPluginTextHelper::OPTION_REGEXP),
        );
    }
}