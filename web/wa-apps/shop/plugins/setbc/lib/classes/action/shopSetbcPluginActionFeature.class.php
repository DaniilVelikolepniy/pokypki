<?php


class shopSetbcPluginActionFeature extends shopSetbcPluginAction
{
    protected function applyFeatureSet($action)
    {
        $model_feature = new shopFeatureModel();
        $special_features = shopSetbcPluginHelper::checkNumericFeature($action['feature_id']) || shopSetbcPluginHelper::checkDateFeature($action['feature_id']);
        $feature = $model_feature->getById($action['feature_id']);
        $fvalues = $model_feature->getFeatureValues($feature);
        if (!$special_features) {
            $this->checkCorrectClassifiersValues('feature', explode(',', $action['value']), array('feature_id' => $action['feature_id']));
        }
        if ($feature['multiple'] && !$special_features) {
            $tmp_values = explode(',', $action['value']);
            $action['value'] = array();
            foreach ($tmp_values as $fv_id) {
                if (isset($fvalues[$fv_id])) {
                    $action['value'][] = $fvalues[$fv_id];
                }
            }
        } elseif (!$special_features) {
            if (isset($fvalues[$action['value']])) {
                $action['value'] = $fvalues[$action['value']];
            } else {
                waLog::log(shopSetbcPluginTextHelper::ERROR_UNKNOWN_FEATURE_VALUE, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                throw new waException(shopSetbcPluginTextHelper::ERROR_UNKNOWN_FEATURE_VALUE, 200);
            }
        }
        $model_product_features = new shopProductFeaturesModel();
        $model_type_features = new shopTypeFeaturesModel();
        $types = $model_type_features->getByField('feature_id', $action['feature_id'], 'type_id');
        foreach ($this->product_ids as $product_id) {
            $product = new shopProduct($product_id);
            $product['features_selectable'] = array();
            if (isset($types[0]) || isset($types[$product->type_id])) {
                is_array($action['value']) ? $new_value = $action['value'] : $new_value = array($action['value']);
                if (!isset($action['del_other']) && $feature['multiple']) {
                    //Чтобы сохранить предыдущие значения, получим их и добавим к массиву
                    $current_product_features = $product->getFeatures();
                    if (isset($current_product_features[$feature['code']])) {
                        $new_value = array_merge($new_value, $current_product_features[$feature['code']]);
                    }
                }
                $data = array($feature['code'] => $new_value);
                $model_product_features->setData($product, $data);
            }
        }
        if (!is_array($action['value'])) {
            $action['value'] = explode(',', $action['value']);
        }
    }

    protected function applyFeatureDel($action)
    {
        $model_feature = new shopFeatureModel();
        $model_product_features = new shopProductFeaturesModel();
        if (!$feature = $model_feature->getById($action['feature_id'])) {
            $this->check = 0;
            return;
        }
        $del_params = array('product_id' => $this->product_ids, 'feature_id' => $action['feature_id']);
        if ($action['act'] == 'del') {
            $this->prepareDateAction($action);
            $del_params['feature_value_id'] = explode(',', $action['value']);
        }
        $model_product_features->deleteByField($del_params);
        if ($feature['multiple']) {
            $model_product_features_selectable = new shopProductFeaturesSelectableModel();
            $del_params['value_id'] = $del_params['feature_value_id'];
            unset($del_params['feature_value_id']);
            $model_product_features_selectable->deleteByField($del_params);
        }
    }

    protected function applyFeatureClear($action)
    {
        $this->applyFeatureDel($action);
    }

    protected function getHtmlControlValues($action, &$params)
    {
        $action['param'] = 'feature';
        return parent::getHtmlControlValues($action, $params);
    }

    protected function getPreHtmlControl($action, &$params)
    {
        // Для получения только последней части со значениями характеристики
        $type = $action['param'];
        if ($type == 'fvalues' && isset($action['feature_id']) && !isset($action['value'])) {
            return;
        }
        $params['options'] = shopSetbcPluginWorker::getFeaturesOptions();
        $params['class'] = ['setbc-action-features-list', 'setbc-rule-action-param'];
        $params['data'] = ['subparam' => 'feature_id'];

        $control_name = 'rule[' . $params['mode'] . 's][' . $params['counter'] . '][feature_id]';
        if (isset($action['feature_id'])) {
            $params['value'] = $action['feature_id'];
        }
        $html = waHtmlControl::getControl(waHtmlControl::SELECT, $control_name, $params);
        if (!isset($action['value']) && !isset($action['feature_id'])) {
            $params['break'] = true;
        }
        return $html;
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $params['numeric'] = shopSetbcPluginHelper::checkNumericFeature($action['feature_id']);
        $params['date'] = shopSetbcPluginHelper::checkDateFeature($action['feature_id']);
        $params['is_feature'] = true;

        $model_feature = new shopFeatureModel();
        $feature = $model_feature->getById($action['feature_id']);
        if ($params['numeric']) {
            waHtmlControl::registerControl('SetbcNumber', array(
                'shopSetbcPluginHtmlControl',
                'getNumberInputHtmlControl'
            ));
            $params['control_type'] = 'SetbcNumber';
        } elseif ($params['date']) {
            $params['control_type'] = waHtmlControl::INPUT;
            $params['field_type'] = 'date';
        } else {
            $params['options'] = shopSetbcPluginWorker::getSelectValues('feature', ['feature_id' => $action['feature_id']]);
            if ($feature['multiple']) {
                $params['type_value'] = 'feature';
                $params['feature_id'] = $action['feature_id'];
                $params['control_type'] = 'SetbcMultiValue';
                $params['rbox'] = true;
            } else {
                $params['control_type'] = waHtmlControl::SELECT;
            }
        }
    }

    private function prepareDateAction(&$action)
    {
        if (shopSetbcPluginHelper::checkDateFeature($action['feature_id']) && $action['value']) {
            $row = (new shopFeatureValuesDoubleModel())->getByField(['feature_id' => $action['feature_id'], 'value' => strtotime($action['value'])]);
            if ($row) {
                $action['value'] = $row['id'];
            }
        }
    }
}