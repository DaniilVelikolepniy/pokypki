<?php


class shopSetbcPluginConditionAdvParams extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        switch ($condition['cond']) {
            case '%LIKE%':
            case 'LIKE%':
            case 'NOT LIKE':
            case '=':
            case 'EMPTY':
            case 'NOT EMPTY':
                $vparams = array_merge($condition, ['table_prefix' => ':table', 'field' => 'value']);
                $where = $this->formWhereTextfields($vparams);
                $vparams = array_merge($vparams, ['field' => 'name', 'value' => $condition['param_name'], 'cond' => '=']);
                $where .= ' AND ' . $this->formWhereTextfields($vparams);
                $this->condition_collection->addJoin('shop_product_params', 'p.id = :table.product_id', $where);
                break;
            case 'NOT PRESENT':
                $model_product_params = new shopProductParamsModel();
                if ($present_ids = array_keys($model_product_params->getByField('name', $condition['param_name'], 'product_id'))) {
                    $this->condition_collection->addWhere('p.id NOT IN(' . shopSetbcPluginHelper::escapeIds($present_ids) . ')');
                } else {
                    $this->condition_collection->addWhere('p.id=0');
                }
                break;
        }
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        if (isset($condition['param_name'])) {
            $params['value'] = $condition['param_name'];
        }
        $html = '';
        if (!$options = self::getValues()) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $control_type = 'SetbcWarning';
            $params['message'] = shopSetbcPluginTextHelper::ERROR_NO_ADV_PARAMS;
            $params['break'] = true;
            return waHtmlControl::getControl($control_type, 'warning', $params);
        }
        $html .= '<span class="grey">key: </span>';
        $params['options'] = $options;
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, 'param_name', $params);
        $html .= '<span class="grey"> value </span>';
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::INPUT;
        $params['class'] = 'long';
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
            array('value' => 'NOT PRESENT', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_PRESENT)
        );
    }

    public static function getValues()
    {
        $model_params = new shopProductParamsModel();
        $query = 'select distinct name from shop_product_params order by name';
        $params = array_keys($model_params->query($query)->fetchAll('name'));
        $values[] = ['title' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE, 'value' => 'no_value'];
        foreach ($params as $param) {
            $values[] = array('title' => $param, 'value' => $param);
        }
        return $values;
    }
}