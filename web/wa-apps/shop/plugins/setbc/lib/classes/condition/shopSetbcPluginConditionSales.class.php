<?php


class shopSetbcPluginConditionSales extends shopSetbcPluginCondition
{
    private $field;

    public function __construct(&$collection)
    {
        parent::__construct($collection);
        $this->field = 'total_sales';
    }

    protected function check($condition)
    {
        $this->condition_collection->addWhere('(p.' . $this->field . $condition['cond'] . $this->escapeData($condition['value']) . ')');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcNumber', array(
            'shopSetbcPluginHtmlControl',
            'getNumberInputHtmlControl'
        ));
        $params['control_type'] = 'SetbcNumber';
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