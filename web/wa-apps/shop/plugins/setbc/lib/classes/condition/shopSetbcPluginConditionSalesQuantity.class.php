<?php


class shopSetbcPluginConditionSalesQuantity extends shopSetbcPluginCondition
{

    protected function check($condition)
    {
        $operation = ifset($condition['cond']);
        $date = date('Y-m-d', time() - $condition['period'] * 86400);
        $model = new waModel();
        $query = <<<SQL
select id from shop_order where create_datetime > "$date"
SQL;
        if ($order_ids = $model->query($query)->fetchAll(null, true)) {
            if (!in_array($operation, ['=', '>', '<'])) {
                throw new waException(sprintf(shopSetbcPluginTextHelper::ERROR_UNKNOWN_PARAM, 'operation'));
            }
            $query = <<<SQL
select sl.product_id from (select soi.product_id, count(*) as sumcount from shop_order_items soi where order_id in(i:order_ids) group by soi.product_id) sl
where sumcount $operation i:val
SQL;
            $product_ids = $model->query($query, ['order_ids' => $order_ids, 'val' => $condition['value']])->fetchAll(null, true);
        } else {
            $product_ids = $order_ids = [0];
        }
        $query = <<<SQL
select p.id from shop_product p where p.id not in (select distinct product_id from shop_order_items where order_id in (i:order_ids))
SQL;
        switch ($operation) {
            case '=':
                if ($condition['value'] == 0) {
                    $product_ids = $model->query($query, ['order_ids' => $order_ids])->fetchAll(null, true);
                }
                break;
            case '<':
                if ($condition['value'] == '0') {
                    $product_ids = [];
                } else {
                    $product_ids = array_merge($product_ids, $model->query($query, ['order_ids' => $order_ids])->fetchAll(null, true));
                }
                break;
        }
        if (!$product_ids) {
            $product_ids = [0];
        }
        $this->condition_collection->addWhere('p.id IN (' . implode(',', $product_ids) . ')');
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $html = '<span class="grey">' . shopSetbcPluginTextHelper::TEXT_LAST_DAYS . '</span>';
        $aparams = [
            'value' => ifset($condition['period'], 1),
            'field_type' => 'number',
            'min' => 1,
            'class' => 'short'
        ];
        $name = self::generateControlName(['mode' => 'condition', 'counter' => $params['counter']], 'period');
        $html .= waHtmlControl::getControl(waHtmlControl::INPUT, $name, $aparams);
        $html .= '<span class="grey">' . shopSetbcPluginTextHelper::TEXT_DAYS . ' </span>&nbsp;&nbsp;&nbsp;';
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::INPUT;
        $params['field_type'] = 'number';
        $params['class'] = 'short';
        $params['min'] = 0;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
            array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
        );
    }
}