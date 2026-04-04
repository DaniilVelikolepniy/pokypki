<?php

class shopSetbcPluginConditionFeature extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $this->conditionClassifiers($condition);
    }

    /**
     * @param $feature_id
     * @return array|bool
     */
    protected function getSpecialFeature($feature_id)
    {
        $model_sf = new shopFeatureModel();
        $feature = $model_sf->getById($feature_id);
        if (!$feature) {
            return false;
        }
        $type = null;
        if (in_array($feature['type'], shopSetbcPluginHelper::FEATURE_NUMERIC_TYPES)) {
            $type = 'numeric';
        } elseif ($feature['type'] == 'date') {
            $type = $feature['type'];
        }
        switch ($type) {
            case 'numeric':
                $point = strpos($feature['type'], '.');
                $point ? $vclass = substr($feature['type'], 0, $point) : $vclass = $feature['type'];
                $feature['value_class'] = 'shopFeatureValues' . ucfirst($vclass) . 'Model';
                // $class_sfv = 'shopFeatureValues' . ucfirst($vclass) . 'Model';
                if ($feature['value_class'] == 'shopFeatureValuesDimensionModel') {
                    $feature['value_field'] = 'value_base_unit';
                } else {
                    $feature['value_field'] = 'value';
                }
                $feature['value_table'] = 'shop_feature_values_' . $vclass;
                break;
            case 'date':
                $feature['value_class'] = 'shopFeatureValuesDateModel';
                $feature['value_field'] = 'value';
                $feature['value_table'] = 'shop_feature_values_double';
                break;
            default:
                return false;
        }
        return $feature;
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $html = '';
        if (isset($condition['feature_id'])) {
            $condition['numeric'] = shopSetbcPluginHelper::checkNumericFeature($condition['feature_id']);
            $condition['date'] = shopSetbcPluginHelper::checkDateFeature($condition['feature_id']);
        }
        if (
            (isset($condition['value']) && isset($condition['feature_id'])) ||
            (!isset($condition['feature_id'])) ||
            (isset($condition['cond']) && in_array($condition['cond'], array('EMPTY','NOT EMPTY')) && ($condition['numeric'] || $condition['date']))
        ) {
            $params['options'] = shopSetbcPluginWorker::getFeaturesOptions();
            $params['class'] = 'setbc-condition-features-list';
            if (isset($condition['feature_id'])) {
                $params['value'] = $condition['feature_id'];
            }
            $html = waHtmlControl::getControl(waHtmlControl::SELECT, 'feature_id', $params);
        }
        if (!isset($condition['feature_id'])) {
            $params['break'] = true;
        }
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['feature_id'] = $condition['feature_id'];
        if (isset($condition['feature_id'])) {
            $params['feature_id'] = $condition['feature_id'];
        }
        if (shopSetbcPluginHelper::checkNumericFeature($condition['feature_id'])) {
            $params['is_feature'] = true;
            waHtmlControl::registerControl('SetbcNumber', array(
                'shopSetbcPluginHtmlControl',
                'getNumberInputHtmlControl'
            ));
            $params['control_type'] = 'SetbcNumber';
        } elseif (shopSetbcPluginHelper::checkDateFeature($condition['feature_id'])) {
            $params['condition'] = $condition;
            waHtmlControl::registerControl('SetbcDate', array(
                'shopSetbcPluginHtmlControl',
                'getDateHtmlControl'
            ));
            $params['control_type'] = 'SetbcDate';
        } else {
            waHtmlControl::registerControl('SetbcMultiValue', array(
                'shopSetbcPluginHtmlControl',
                'getMultivalueHtmlControl'
            ));
            $params['control_type'] = 'SetbcMultiValue';
            if ($params['disabled']) {
                $params['additionals'][] = 'disabled';
            }
        }
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        if (shopSetbcPluginHelper::checkNumericFeature($condition['feature_id'])) {
            $conds = array(
                array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
                array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
                array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS),
                array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
                array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
            );
        } elseif (shopSetbcPluginHelper::checkDateFeature($condition['feature_id'])) {
            $params['class'] = 'setbc-rule-condition-cond-date';
            $conds = array(
                array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EXACTLY),
                array('value' => '>=', 'title' => shopSetbcPluginTextHelper::OPTION_AFTER),
                array('value' => '<=', 'title' => shopSetbcPluginTextHelper::OPTION_BEFORE),
                array('value' => 'last', 'title' => shopSetbcPluginTextHelper::OPTION_LASTDAYS),
                array('value' => 'before_last', 'title' => shopSetbcPluginTextHelper::OPTION_BEFORE_LASTDAYS),
                array('value' => 'within', 'title' => shopSetbcPluginTextHelper::OPTION_WITHIN_DAYS),
                array('value' => 'within_after', 'title' => shopSetbcPluginTextHelper::OPTION_WITHIN_DAYS_AFTER),
                array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
                array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
            );
        } else {
            $conds = array(
                array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
                array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
                array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
                array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
            );
        }
        return $conds;
    }

    public static function getValues($params)
    {
        $values = [];
        $model = new shopFeatureModel();
        $feature = $model->getById($params['feature_id']);
        $fvalues = $model->getFeatureValues($feature);
        foreach ($fvalues as $key => $v) {
            if (is_object($v)) {
                $v = $v['value'];
            }
            $values[] = array('value' => $key, 'title' => $v);
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }
}