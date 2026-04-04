<?php


class shopSetbcPluginConditionSku extends shopSetbcPluginCondition
{
    private $field;

    public function __construct(&$collection)
    {
        parent::__construct($collection);
        $this->field = 'sku';
    }

    protected function check($condition)
    {
        $where = $this->formWhereTextfields(array_merge($condition, ['table_prefix' => ':table', 'field' => $this->field]));
        $this->condition_collection->addJoin('shop_product_skus', 'p.id = :table.product_id', $where);
    }

    protected function checkSkuName($condition)
    {
        $this->field = 'name';
        $this->check($condition);
    }

    protected function checkSkuCount($condition)
    {
        $this->field = 'sku_count';
        $this->condition_collection->addWhere('(p.' . $this->field . $condition['cond'] . $this->escapeData($condition['value']) . ')');
    }

    protected function checkSkuAvailable($condition)
    {
        $this->condition_collection->addJoin('shop_product_skus', 'p.id = :table.product_id', ':table.available=' . $this->escapeData($condition['value']));
    }

    protected function checkSkuType($condition)
    {
        $this->condition_collection->addWhere('(p.sku_type=' . $this->escapeData($condition['value']) . ')');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        switch ($condition['ext']) {
            case null:
            case 'name':
                $params['control_type'] = waHtmlControl::INPUT;
                $params['class'] = 'long';
                $params['disabled'] = in_array(ifset($condition['cond']), ['EMPTY', 'NOT EMPTY', 'DOUBLE']);
                break;
            case 'count':
                waHtmlControl::registerControl('SetbcNumber', array(
                    'shopSetbcPluginHtmlControl',
                    'getNumberInputHtmlControl'
                ));
                $params['control_type'] = 'SetbcNumber';
                break;
            case 'available':
                $params['options'] = array(
                    array('value' => '1', 'title' => shopSetbcPluginTextHelper::OPTION_AVAILABLE),
                    array('value' => '0', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_AVAILABLE)
                );
                $params['control_type'] = waHtmlControl::SELECT;
                break;
            case 'type':
                $params['options'] = array(
                    array('value' => '0', 'title' => wa()->whichUI('shop') === '1.3' ? shopSetbcPluginTextHelper::OPTION_SKU_VARIANTS : shopSetbcPluginTextHelper::OPTION_SKU_BY_NAME),
                    array('value' => '1', 'title' => wa()->whichUI('shop') === '1.3' ? shopSetbcPluginTextHelper::OPTION_SKU_SELECTABLE : shopSetbcPluginTextHelper::OPTION_SKU_BY_FEATURES)
                );
                $params['control_type'] = waHtmlControl::SELECT;
                break;
        }
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        switch ($condition['ext']) {
            case null:
            case 'name':
                $conds = array(
                    array('value' => '%LIKE%', 'title' => shopSetbcPluginTextHelper::OPTION_TEXT_LIKE),
                    array('value' => 'NOT LIKE', 'title' => shopSetbcPluginTextHelper::OPTION_TEXT_LIKE_NOT),
                    array('value' => 'LIKE%', 'title' => shopSetbcPluginTextHelper::OPTION_TEXT_LIKE_START),
                    array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                    array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY),
                    array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
                    array('value' => 'DOUBLE', 'title' => shopSetbcPluginTextHelper::OPTION_DOUBLE),
                    array('value' => 'REGEXP', 'title' => shopSetbcPluginTextHelper::OPTION_REGEXP),
                );
                break;
            case 'available':
                $params['control_type'] = waHtmlControl::HIDDEN;
                $params['value'] = '=';
                $conds = false;
                break;
            case 'count':
                $conds = array(
                    array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                    array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
                    array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
                    array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
                );
                break;
        }
        return $conds;
    }
}