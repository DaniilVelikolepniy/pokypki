<?php


class shopSetbcPluginConditionImage extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        switch ($condition['cond']) {
            case 'EMPTY':
            case 'NOT EMPTY':
                $condition['cond'] == 'EMPTY' ? $sql_condition = ' IS NULL ' : $sql_condition = ' IS NOT NULL ';
                $this->condition_collection->addWhere('(p.image_id' . $sql_condition . ')');
                break;
            case 'COUNT':
                $operation = ifset($condition['operation']);
                if (!in_array($operation, ['=', '!=', '>', '<'])) {
                    break;
                }
                $query = <<<SQL
select sl.product_id from (select product_id, count(*) as sumcount from shop_product_images group by product_id) sl where sl.sumcount $operation ?
SQL;
                if(!$product_ids = array_keys((new waModel())->query($query, $condition['value'])->fetchAll('product_id'))){
                    $product_ids = ['0'];
                }
                $this->condition_collection->addWhere('p.id IN (' . implode(',', $product_ids) . ')');
                break;
        }
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::INPUT;
        $params['field_type'] = 'number';
        $params['min'] = 0;
        $params['value'] = (ifset($params['value'], 0));
        $add_params = [
            'options' => [
                array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
                array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
                array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
            ],
            'value' => ifset($condition['operation']),
            'disabled' => $condition['cond'] != 'COUNT',
        ];
        if ($condition['cond'] != 'COUNT') {
            $params['disabled'] = $add_params['disabled'] = true;
            $params['style'] = $add_params['style'] = 'display:none;';
        }
        $params['class'] = $add_params['class'] = 'setbc-image-quantity';
        $params['add_html'] = waHtmlControl::getControl(waHtmlControl::SELECT, parent::generateControlName(['counter' => $params['counter'], 'mode' => 'condition'], 'operation'), $add_params);
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        $params['class'] = 'setbc-image-count';
        return array(
            array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_PRESENT),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_PRESENT),
            array('value' => 'COUNT', 'title' => shopSetbcPluginTextHelper::OPTION_IMAGE_COUNT),
        );
    }
}