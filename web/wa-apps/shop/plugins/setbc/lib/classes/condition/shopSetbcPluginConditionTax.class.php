<?php


class shopSetbcPluginConditionTax extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        switch ($condition['cond']) {
            case 'EMPTY':
                $where = '(p.tax_id=0 OR p.tax_id IS NULL)';
                break;
            case 'NOT EMPTY':
                $where = '(p.tax_id!=0 AND p.tax_id IS NOT NULL)';
                break;
            case 'NOT IN':
                $where = '(p.tax_id!=0 AND p.tax_id NOT IN(' . shopSetbcPluginHelper::escapeIds($condition['value']) . '))';
                break;
            case 'IN':
                $where = '(p.tax_id IN (' . shopSetbcPluginHelper::escapeIds($condition['value']) . '))';
                break;
        }
        $this->condition_collection->addWhere($where);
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
        return array(
            array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
            array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
        );
    }

    public static function getValues()
    {
        $model_tax = new shopTaxModel();
        foreach ($model_tax->getAll('id') as $tax) {
            $values[] = array(
                'value' => $tax['id'],
                'title' => $tax['name']
            );
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }
}