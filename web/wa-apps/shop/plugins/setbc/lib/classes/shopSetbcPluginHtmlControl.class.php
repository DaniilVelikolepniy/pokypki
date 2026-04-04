<?php

class shopSetbcPluginHtmlControl
{

    public function getConditionHtml($type, $count = 0, $condition = array())
    {
        $atype = explode('_', $type);
        $class = 'shopSetbcPluginCondition' . ucfirst($atype[0]);
        $manager = new $class($class);
        $html = $manager->getHtmlControl($type, $count, $condition);
        return $html;
    }

    public function getActionHtml($type, $count = 0, $action = [])
    {
        if ($type == 'fvalues') $type = 'feature';
        $class = 'shopSetbcPluginAction' . ucfirst($type);
        $manager = new $class($class);
        $html = $manager->getHtmlControl(ifset($action['param'], $type), $count, $action);
        return $html;
    }

    public static function getMultivalueHtmlControl($name, $params = array())
    {
        $name_join = str_replace('[value]', '[join]', $name);
        isset($params['additionals']) ? $additionals = implode(' ', $params['additionals']) : $additionals = '';

        if (!isset($params['type_value'])) {
            return sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'type_value');
        }
        if (!isset($params['counter'])) {
            return sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'counter');
        }
        if ($params['type_value'] == 'feature' && !isset($params['feature_id'])) {
            return sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'feature_id');
        }
        if (!isset($params['join'])) {
            $params['join'] = null;
        }
        $value_text = '';
        if (($params['value'] && $params['value'] != 'no_value') || (wa_is_int($params['value']) && $params['value'] == 0)) {
            isset($params['feature_id']) ? $feature_id = $params['feature_id'] : $feature_id = null;
            $cntrl = new shopSetbcPluginHtmlControl();
            $parse_value = $cntrl->parseMultivalue($params['type_value'], $params['value'], $params['join'], $feature_id);
            $value_text = $parse_value['value_text'];
        } else {
            $value_text = shopSetbcPluginTextHelper::MULTIVALUE_TEXT_DEFAULT;
            $params['value'] = 'no_value';
        }
        $html = '<input id="setbc-' . $params['mode'] . '-multivalue-text-' . $params['counter'] . '" class="" type="text" readonly value="' . $value_text . '" size="' . shopSetbcPluginTextHelper::MULTIVALUE_INPUT_SIZE . '" ' . $additionals . '>';
        $html .= '<input name="' . $name . '" id="setbc-' . $params['mode'] . '-multivalue-value-' . $params['counter'] . '" class="" type="hidden" value="' . $params['value'] . '" >';
        $html .= '<input name="' . $name_join . '" id="setbc-' . $params['mode'] . '-multivalue-join-' . $params['counter'] . '" class="" type="hidden" value="' . $params['join'] . '" >';
        $html .= '<input id="setbc-' . $params['mode'] . '-multivalue-button-' . $params['counter'] . '" class="setbc-multivalue-button" type="button" data-type="' . $params['type_value'] . '" data-count="' . $params['counter'] . '" data-mode="' . $params['mode'] . '"  value=" ... " ' . $additionals . '>';

        if ($params['type_value'] == 'feature') {
            $html = sprintf(shopSetbcPluginTextHelper::CONTROL_FEATURE_WRAPPER, $params['counter'], $html);
        }

        return $html;
    }

    public static function getNumberInputHtmlControl($name, $params = array())
    {
        if (!isset($params['counter'])) {
            return sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'counter');
        }
        $class = $disabled = $info_number = $hidden = '';
        if (isset($params['disabled']) && $params['disabled']) {
            $disabled = ' disabled="disabled" ';
        }
        if (isset($params['hidden']) && $params['hidden']) {
            $hidden = ' style="display:none;" ';
        }
        if (isset($params['class']) && $params['class']) {
            if (is_array($params['class'])) {
                foreach ($params['class'] as $c) {
                    $class .= ' ' . $c;
                }
            } else {
                $class = $params['class'];
            }
            $class = ' class="' . $class . '" ';
        }

        if (isset($params['is_feature'])) {
            $config = wa('shop')->getConfig();
            $files = array(
                $config->getConfigPath('dimension.php'),
                $config->getConfigPath('data/dimension.php', false)

            );
            $view = wa()->getView();
            foreach ($files as $file_path) {
                if (file_exists($file_path)) {
                    $config = include($file_path);
                    if ($config && is_array($config)) {
                        $view->assign('units', $config);
                        break;
                    }
                }
            }
            $view->assign('path_css', wa()->getAppStaticUrl() . 'plugins/setbc/css/setbc.css');
            $info_number = $view->fetch(wa()->getAppPath('plugins/setbc/templates/number_info.html'));
        }
        return $html = '<input type="number" id="setbc-' . $params['mode'] . '-numeric-' . $params['counter'] . '" name="' . $name . '" value="' . $params['value'] . '"' . $disabled . $hidden . $class . ' >' . $info_number;
    }

    public static function getDateHtmlControl($name, $params = array())
    {
        if (!isset($params['counter'])) {
            return sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'counter');
        }
        $value = ifset($params['value'], '');
        $date_value = $date_hidden = $date_disabled = $day_value = $day_hidden = $day_disabled = '';
        if (isset($params['condition']['cond']) && in_array($params['condition']['cond'], ['last', 'before_last', 'within', 'within_after'])) {
            $date_hidden = ' hidden="hidden" ';
            $date_disabled = ' disabled="disabled" ';
            $day_value = $value;
        } elseif (isset($params['condition']['cond']) && in_array($params['condition']['cond'], ['EMPTY', 'NOT EMPTY'])) {
            $date_hidden = $day_hidden = ' hidden="hidden" ';
            $date_disabled = $day_disabled = ' disabled="disabled" ';
        } else {
            $day_hidden = ' hidden="hidden" ';
            $day_disabled = ' disabled="disabled" ';
            $date_value = $value;
        }
        $html = '<input name="' . $name . '" id="setbc-' . $params['mode'] . '-date-' . $params['counter'] . '" type="date"' . $date_hidden . $date_disabled . 'value="' . $date_value . '" class="setbc-date-control"> <input name="' . $name . '" id="setbc-' . $params['mode'] . '-day-' . $params['counter'] . '" type="number" min="0" value="' . $day_value . '"' . $day_hidden . $day_disabled . '"  class="setbc-date-control">';
        return $html;
    }

    public static function getCheckboxRightHtmlControl($name, $params = array())
    {
        $params['value'] === 'on' ? $checked = 'checked' : $checked = null;
        $html = '<div class="setbc-control setbc-right-box" %s><input type="checkbox" id="setbc-' . $params['mode'] . '-checkbox-' . $params['counter'] . '" name="' . $name . '" %s %s>&nbsp;<span class="small">' . $params['rtitle'] . '</span></div>';
        return sprintf($html, $params['display'] ? '' : 'style="display:none;"', $checked, $params['display'] ? '' : 'disabled');
    }

    public static function getPriceSetHtmlControl($name, $params = array())
    {
        if (!isset($params['counter'])) {
            return sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'counter');
        }
        $prices = array(
            'price' => shopSetbcPluginTextHelper::FIELD_PRICE,
            'purchase_price' => shopSetbcPluginTextHelper::FIELD_PURCHASE_PRICE,
            'compare_price' => shopSetbcPluginTextHelper::FIELD_COMPARE_PRICE,
        );
        $values = array(
            'rounding' => ifset($params['action']['rounding'], null),
            'change_type' => ifset($params['action']['change_type'], null),
            'value' => ifset($params['action']['value'], null),
            'price_from' => ifset($params['action']['price_from'], null),
            'price_set' => ifset($params['action']['price_set'], null),
            'factor' => ifset($params['action']['factor'], null),
            'param' => ifset($params['action']['param'], null),
            'up_only' => ifset($params['action']['up_only'], null),
        );

        $rounding = self::getRoundValues();

        $html = waHtmlControl::getControl(waHtmlControl::SELECT, $name . '[price_set]', array('options' => $prices, 'value' => $values['price_set'])) . '<strong> = </strong>';
        $html .= waHtmlControl::getControl('SELECT', $name . '[price_from]', array('options' => $prices, 'value' => $values['price_from']));
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, $name . '[factor]', array('options' => array('+' => shopSetbcPluginTextHelper::OPTION_ENLARGE, '-' => shopSetbcPluginTextHelper::OPTION_DECREASE), 'value' => $values['factor']));
        $html .= '<input type="number" id="setbc-action-' . $params['counter'] . '" name="' . $name . '[value]" value="' . $params['value'] . '">';
        //TODO Не забыть брать валюту магазина по умолчанию. Посмотреть в каких валютах хранится цена.
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, $name . '[change_type]', array('options' => array('percent' => shopSetbcPluginTextHelper::OPTION_PERCENT, 'currency' => shopSetbcPluginTextHelper::OPTION_PRODUCT_CURRENCY), 'value' => $values['change_type']));
        $html .= '&nbsp;&nbsp;<span class="grey">' . shopSetbcPluginTextHelper::TEXT_ROUNDING . '</span>' . waHtmlControl::getControl(waHtmlControl::SELECT, $name . '[rounding]', array('options' => $rounding, 'value' => $values['rounding']));
        $html .= '&nbsp;' . waHtmlControl::getControl(waHtmlControl::CHECKBOX, $name . '[up_only]', array('value' => $values['up_only']));
        $html .= '<span class="gray">' . shopSetbcPluginTextHelper::TEXT_ROUNDING_UP_ONLY . '</span>';

        return $html;
    }

    public static function getWarningHtmlControl($name, $params = array())
    {
        $html = '<span class="small red"><i class="icon16 exclamation"></i> ' . $params['message'] . '</span>';
        return $html;
    }

    public static function getAdvParamsHtmlControl($name, $params = array())
    {
        $control_params = [
            'value' => $params['act'] == 'setFeatureValue' ? ifset($params['value']) : null,
            'disabled' => $params['act'] == 'setFeatureValue' ? false : true,
            'style' => $params['act'] == 'setFeatureValue' ? '' : 'display:none;',
            'class' => 'setbc-action-features-list',
        ];
        $control_params['options'] = shopSetbcPluginWorker::getFeaturesOptions();
        $html = waHtmlControl::getControl(waHtmlControl::SELECT, $name, $control_params);

        $control_params = array(
            'value' => $params['act'] == 'setPriceValue' ? ifset($params['value']) : null,
            'disabled' => $params['act'] == 'setPriceValue' ? false : true,
            'style' => $params['act'] == 'setPriceValue' ? '' : 'display:none;',
            'class' => 'setbc-action-adv-params-value-price',
            'options' => array(
                array('value' => 'price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PRICE),
                array('value' => 'compare_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_COMPARE_PRICE),
                array('value' => 'purchase_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PURCHASE_PRICE)
            )
        );
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, $name, $control_params);

        $control_params = array(
            'value' => $params['act'] == 'setPriceValue' ? null : ifset($params['value']),
            'disabled' => $params['act'] == 'set' || !$params['act'] ? false : true,
            'style' => in_array($params['act'], ['setPriceValue', 'setFeatureValue']) ? 'display:none;' : '',
            'class' => 'setbc-action-adv-params-value-free long',
        );
        $html .= waHtmlControl::getControl(waHtmlControl::INPUT, $name, $control_params);

        $control_params = array(
            'value' => ifset($params['action']['rounding']),
            'disabled' => $params['act'] == 'setPriceValue' ? false : true,
            'style' => $params['act'] == 'setPriceValue' ? '' : 'display:none;',
            'class' => 'setbc-action-adv-params-value-price',
            'options' => self::getRoundValues()
        );
        $name = str_replace('[value]', '[rounding]', $name);
        $html .= '&nbsp;&nbsp;<span class="grey setbc-action-adv-params-value-price" style="' . $control_params['style'] . '">' . shopSetbcPluginTextHelper::TEXT_ROUNDING . '</span>' . waHtmlControl::getControl(waHtmlControl::SELECT, $name, $control_params);

        $control_params['value'] = ifset($params['action']['up_only']);
        $name = str_replace('[rounding]', '[up_only]', $name);
        $html .= '&nbsp;' . waHtmlControl::getControl(waHtmlControl::CHECKBOX, $name, $control_params);
        $html .= '<span class="gray setbc-action-adv-params-value-price" style="' . $control_params['style'] . '">' . shopSetbcPluginTextHelper::TEXT_ROUNDING_UP_ONLY . '</span>';

        return $html;
    }

    public static function getPluginFieldsHtmlControl($name, $params = array())
    {
        $control_params = [
            'value' => $params['action']['act'] == 'setFeatureValue' ? ifset($params['value']) : null,
            'disabled' => $params['action']['act'] == 'setFeatureValue' ? false : true,
            'style' => $params['action']['act'] == 'setFeatureValue' ? '' : 'display:none;',
            'class' => 'setbc-action-features-list',
        ];
        $control_params['options'] = shopSetbcPluginWorker::getFeaturesOptions();
        $html = waHtmlControl::getControl(waHtmlControl::SELECT, $name, $control_params);

        $control_params = [
            'value' => $params['action']['act'] == 'setPriceValue' ? ifset($params['value']) : null,
            'disabled' => $params['action']['act'] == 'setPriceValue' ? false : true,
            'style' => $params['action']['act'] == 'setPriceValue' ? '' : 'display:none;',
            'class' => 'setbc-action-prices-list',
        ];
        $control_params['options'] = [
            'price' => shopSetbcPluginTextHelper::FIELD_PRICE,
            'purchase_price' => shopSetbcPluginTextHelper::FIELD_PURCHASE_PRICE,
            'compare_price' => shopSetbcPluginTextHelper::FIELD_COMPARE_PRICE,
        ];
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, $name, $control_params);

        $control_params = [
            'field_type' => ifset($params['field_type'], 'text'),
            'value' => $params['action']['act'] !== 'clear' ? ifset($params['value']) : null,
            'disabled' => in_array($params['action']['act'], ['setFeatureValue', 'clear', 'setPriceValue']) ? 'disabled' : false,
            'style' => in_array($params['action']['act'], ['setFeatureValue', 'setPriceValue']) ? 'display:none;' : '',
            'class' => 'setbc-action-value-free',
        ];
        $html .= waHtmlControl::getControl(waHtmlControl::INPUT, $name, $control_params);
        return $html;
    }

    /**
     * Преобразовывает данные для Multivalue control
     *
     * @param string $type_value
     * @param
     *            mixed: array|string $values
     * @param string $join
     * @param integer $feature_id
     * @return array
     */
    public function parseMultivalue($type_value, $values, $join = null, $feature_id = null)
    {
        $value_text = '';
        if (!is_array($values)) {
            $values = explode(',', $values);
        }
        switch ($type_value) {
            case 'badge':
                if (!$values = shopSetbcPluginConditionBadge::checkBadgeValues($values)) {
                    return array(
                        'value' => 'no_value',
                        'value_text' => shopSetbcPluginTextHelper::MULTIVALUE_TEXT_DEFAULT,
                        'join' => 'OR'
                    );
                }
                $badges = shopSetbcPluginHelper::getBages();
                foreach ($values as $value_id) {
                    $value_text .= $badges[$value_id]['name'] . ', ';
                }
                break;
            case 'category':
            case 'category_base':
                $model = new shopCategoryModel();
            case 'set':
                if (!isset($model)) {
                    $model = new shopSetModel();
                }
            case 'service':
                if (!isset($model)) {
                    $model = new shopServiceModel();
                }
            case 'tax':
                if (!isset($model)) {
                    $model = new shopTaxModel();
                }
                $sources = $model->getAll('id');
                foreach ($values as $value_id) {
                    if (isset($sources[$value_id])) {
                        $value_text .= $sources[$value_id]['name'] . ', ';
                    } else {
                        $value_text .= shopSetbcPluginTextHelper::ERROR_UNKNOWN_CLASSIFIER . ', ';
                    }
                }
                break;
            case 'feature':
                $model_feature = new shopFeatureModel();
                $features = $model_feature->where(shopSetbcPluginTextHelper::FEATURES_WHERE)->fetchAll('id');
                if (!isset($features[$feature_id])) {
                    $value_text = shopSetbcPluginTextHelper::ERROR_UNKNOWN_CLASSIFIER . '  ';
                    break;
                }
                $fvalues = $model_feature->getFeatureValues($features[$feature_id]);
                foreach ($values as $key => &$value_id) {
                    $value_text .= $fvalues[$value_id] . ', ';
                }
                break;
            case 'tag':
                $model_tag = new shopTagModel();
                $sources = $model_tag->getAll('id');
                foreach ($values as $key => $value_id) {
                    $value_text .= $sources[$value_id]['name'] . ', ';
                }
                break;
        }
        $value_text = mb_substr($value_text, 0, mb_strlen($value_text) - 2);
        if ($join) {
            $join == 'AND' ? $join_txt = shopSetbcPluginTextHelper::TEXT_JOIN_AND : $join_txt = shopSetbcPluginTextHelper::TEXT_JOIN_OR;
            $join_txt = '(' . $join_txt . ')';
        } else {
            $join_txt = '';
        }
        if (count($values)) {
            $total_text = sprintf(shopSetbcPluginTextHelper::MULTIVALUE_TEXT_SELECTED, count($values), $join_txt);
            if (mb_strlen($value_text) + mb_strlen($total_text) > shopSetbcPluginTextHelper::MULTIVALUE_INPUT_SIZE + 5) {
                $value_text = mb_substr($value_text, 0, shopSetbcPluginTextHelper::MULTIVALUE_INPUT_SIZE + 5 - mb_strlen($total_text) - 3) . '...' . $total_text;
            } else {
                $value_text = $value_text . $total_text;
            }
        } else {
            $value_text = shopSetbcPluginTextHelper::MULTIVALUE_TEXT_DEFAULT;
        }
        $value = implode(',', $values);
        $value_text = str_replace('"', "''", $value_text);
        return compact('value', 'value_text', 'join');
    }

    public static function getPriceOperationHtmlControl($name, $params = array())
    {
        $params['options'] = array(
            array('value' => '+', 'title' => ' + '),
            array('value' => '-', 'title' => ' - '),
            array('value' => '*', 'title' => ' * '),
            array('value' => '/', 'title' => ' / ')
        );
        $operation_count = ifset($params['operation_count'], 0);
        $name = $name . '[' . $operation_count . ']';
        $params['value'] = ifset($params['operator']);
        $html = waHtmlControl::getControl(waHtmlControl::SELECT, $name . '[operator]', $params);
        $params['options'] = array(
            array('value' => 'price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PRICE),
            array('value' => 'compare_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_COMPARE_PRICE),
            array('value' => 'purchase_price', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_PURCHASE_PRICE),
            array('value' => 'number', 'title' => shopSetbcPluginTextHelper::OPTION_PRICE_NUMBER)
        );
        $params['class'] = 'setbc-select-price-value ';
        $params['value'] = ifset($params['price_type']);
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, $name . '[price_type]', $params);
        $params['disabled'] = ifset($params['value']) !== 'number';
        $params['class'] = ['short', $params['disabled'] ? 'hidden' : ''];
        $params['counter'] .= '_' . $operation_count;
        $params['value'] = ifset($params['nvalue']);
        $html .= waHtmlControl::getControl('SetbcNumber', $name . '[nvalue]', $params);
        return $html;
    }

    public static function getRoundValues()
    {
        return array(
            '0' => shopSetbcPluginTextHelper::TEXT_ROUNDING_NO,
            '0.01' => 0.01,
            '0.1' => 0.1,
            '1' => 1,
            '10' => 10,
            '100' => 100
        );
    }
}