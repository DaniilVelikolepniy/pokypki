<?php


class shopSetbcPluginConditionPrice extends shopSetbcPluginCondition
{
    private $field;

    public function __construct(&$collection)
    {
        parent::__construct($collection);
        $this->field = 'price';
    }

    protected function check($condition)
    {
        if (is_numeric($condition['value'])) {
            $where_value = '"' . $this->escapeData($condition['value']) . '"';
        } else {
            $where_value = ':table.' . $this->escapeData($condition['value']);
        }
        $this->condition_collection->addJoin('shop_product_skus', 'p.id = :table.product_id', ':table.' . $this->field . $condition['cond'] . $where_value);
    }

    protected function checkPriceCompare($condition)
    {
        $this->field = 'compare_price';
        $this->check($condition);
    }

    protected function checkPricePurchase($condition)
    {
        $this->field = 'purchase_price';
        $this->check($condition);
    }

    protected function checkPriceDiff($condition)
    {
        $where = $this->escapeData(':table.' . $condition['over']);
        foreach ($condition['operations'] as $operation) {
            $where .= $operation['operator'];
            if ($operation['price_type'] == 'number') {
                $where .= $this->escapeData($operation['nvalue']);
            } else {
                $where .= ':table.' . $this->escapeData($operation['price_type']);
            }
        }
        $where .= $condition['cond'] . $condition['value'];
        $this->condition_collection->addJoin('shop_product_skus', 'p.id = :table.product_id', $where);
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcNumber', array(
            'shopSetbcPluginHtmlControl',
            'getNumberInputHtmlControl'
        ));
        $html = '';
        if ($condition['ext'] == 'diff') {
            waHtmlControl::registerControl('SetbcPriceOperation', array(
                'shopSetbcPluginHtmlControl',
                'getPriceOperationHtmlControl'
            ));
            if (!ifset($condition['operation_only'])) {
                $params['options'] = array(
                    array('value' => 'price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PRICE),
                    array('value' => 'compare_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_COMPARE_PRICE),
                    array('value' => 'purchase_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PURCHASE_PRICE)
                );
                $params['value'] = ifset($condition['over']);
                $html = waHtmlControl::getControl(waHtmlControl::SELECT, 'over', $params);
            }
            $operations = ifset($condition['operations'], [[]]);
            $operation_count = ifset($condition['operation_count'], 0);
            foreach ($operations as $operation) {
                if (isset($operation['value'])) {
                    $operation['nvalue'] = $operation['value'];
                    unset($operation['value']);
                }
                $params['operation_count'] = $operation_count;
                $html .= waHtmlControl::getControl('SetbcPriceOperation', 'operations', array_merge($params, $operation));
                unset($params['operator'], $params['price_type'], $params['nvalue']);
                $operation_count++;
            }
            if (ifset($condition['operation_only'])) {
                $params['break'] = true;
            } else {
                $html .= '<span class="small"><a class="setbc-price-operation" href="#" operation-count="' . ifempty($condition['operation_count'], 1) . '" title="' . shopSetbcPluginTextHelper::TEXT_ADD_OPERATION . '"><i class="icon10 add"></i></a></span>&nbsp;&nbsp;&nbsp;';
            }
        }
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        if ($condition['ext'] != 'diff') {
            $params['options'] = array(
                array('value' => 'number', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_NUMBER),
                array('value' => 'price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PRICE),
                array('value' => 'compare_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_COMPARE_PRICE),
                array('value' => 'purchase_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PURCHASE_PRICE)
            );
            $params['class'] = 'setbc-select-price-value';

            $params['add_html'] = waHtmlControl::getControl(waHtmlControl::SELECT, 'value', $params);

            if ($params['value'] && !(int)$params['value']) {
                $params['value'] = null;
                $params['hidden'] = $params['disabled'] = true;
            }
        }
        $params['class'] = 'setbc-input-price-value';
        $params['control_type'] = 'SetbcNumber';
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        if ($condition['ext'] == 'diff') {
            $conds = array(
                array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
                array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
            );
        } else {
            $conds = array(
                array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
                array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
                array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
            );
        }
        return $conds;
    }

    public static function checkConditionValues($condition)
    {
        if (!doubleval($condition['value']) || !is_array($condition['operations'])) {
            return false;
        }
        foreach ($condition['operations'] as $key => &$operation) {
            switch ($operation['price_type']) {
                case 'number':
                    str_replace(',', '.', $operation['nvalue']);
                    if (!doubleval($operation['nvalue'])) {
                        return false;
                    }
                    break;
                case 'price':
                case 'compare_price':
                case 'purchase_price':
                    break;
                default:
                    unset($condition['operations'][$key]);
                    break;
            }
        }
        $condition['operations'] = json_encode($condition['operations']);
        return $condition;
    }
}