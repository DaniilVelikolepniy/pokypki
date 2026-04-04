<?php

class shopSetbcPluginConditionCategory extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        try {
            $this->conditionClassifiers($condition);
        } catch (Exception $e) {

        }
    }

    protected function checkCategoryBase($condition)
    {
        if ($condition['cond'] == 'EMPTY') {
            $this->condition_collection->addWhere(
                '(p.category_id IS NULL OR p.category_id="")'
            );
        } else {
            $this->condition_collection->addWhere(
                '(p.category_id ' .
                $this->escapeData($condition['cond']) .
                ' (' .
                shopSetbcPluginHelper::escapeIds(explode(',', $condition['value'])) .
                '))');
            $this->checkCorrectClassifiersValues('category', explode(',', $condition['value']));
        }
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $html = '';
        if (ifempty($condition['ext']) != 'base') {
            $params['options'] = array(
                array('value' => 0, 'title' => shopSetbcPluginTextHelper::OPTION_NOT_INCLUDE_CATS),
                array('value' => 1, 'title' => shopSetbcPluginTextHelper::OPTION_INCLUDE_CATS)
            );
            $params['value'] = ifset($condition['include_cats']);
            $html = waHtmlControl::getControl(waHtmlControl::SELECT, 'include_cats', $params);
        }
        return $html;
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
        if (ifset($condition['ext']) == 'base') {
            $values = array(
                array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
                array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
            );
        } else {
            $values = array(
                array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_CONTAINED),
                array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_CONTAINED),
            );
        }
        return $values;
    }

    public static function getValues()
    {
        $model = new shopCategoryModel();
        $values = $model->getFullTree('', true);
        return $values;
    }
}