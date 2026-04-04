<?php

class shopSetbcPluginActionPlPrice extends shopSetbcPluginAction
{
    protected function applyPlPriceSet($action)
    {
        $data = [
            'price_plugin_' . $action['price_id'] => ifset($action['value'], 0),
            'price_plugin_type_' . $action['price_id'] => ifset($action['type'], ''),
            'price_plugin_currency_' . $action['price_id'] => ifset($action['currency']),
            'price_plugin_markup_price_' . $action['price_id'] => ifset($action['source_price'], 'price')
        ];
        try {
            $model = new shopProductSkusModel();
            $model->updateByField(['product_id' => $this->product_ids], $data);
        } catch (Exception $e) {
            waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
        }
    }

    protected function applyPlPriceDel($action)
    {
        foreach (['value', 'type', 'currency', 'source_price'] as $field) {
            unset($action[$field]);
        }
        $this->applyPlPriceSet($action);
    }

    protected function getPreHtmlControl($action, &$params)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('price', '4.2.3')) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['message'] = sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, 'price');
            $params['break'] = true;
            return waHtmlControl::getControl('SetbcWarning', 'rule[' . $params['mode'] . 's][' . $params['counter'] . ']' . '[change_type]', $params);
        } elseif (!(new shopPricePluginModel())->getAll()) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['message'] = sprintf(shopSetbcPluginTextHelper::PLUGIN_NOT_CONFIGURED, wa()->getPlugin('price')->getName());
            $params['break'] = true;
            return waHtmlControl::getControl('SetbcWarning', 'rule[' . $params['mode'] . 's][' . $params['counter'] . ']' . '[change_type]', $params);
        }
        $params['class'] = 'setbc-plprice-act';
    }


    public function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcPlPriceAction', array(
            'shopSetbcPluginActionPlPrice',
            'getPlPriceActionHtmlControl'
        ));
        $params['action'] = $action;
        $params['control_type'] = 'SetbcPlPriceAction';
    }

    public static function getPlPriceActionHtmlControl($name, $params)
    {
        $prices = (new shopPricePluginModel())->getAll();
        $html = '';
        $options = [['value' => '0', 'title' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE]];
        foreach ($prices as $price) {
            $options[] = ['value' => $price['id'], 'title' => $price['name']];
        }
        $params['options'] = $options;
        $params['value'] = ifset($params['action']['price_id']);
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, parent::generateControlName($params, 'price_id'), $params);
        $params['options'] = [
            '' => shopSetbcPluginTextHelper::OPTION_PLPRICE_PRICE,
            '%' => shopSetbcPluginTextHelper::OPTION_PLPRICE_PERCENT,
            '+' => shopSetbcPluginTextHelper::OPTION_PLPRICE_PLUS
        ];
        $params['value'] = ifset($params['action']['type']);
        $params['class'] = ['setbc-act-plprice-sets', 'setbc-act-plprice-type'];
        if ($params['action']['act'] == 'del') {
            $params['style'] = 'display: none;';
            $params['disabled'] = true;
        }
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, parent::generateControlName($params, 'type'), $params);
        $params['field_type'] = 'number';
        $params['value'] = ifset($params['action']['value']);
        $params['class'] = ['setbc-act-plprice-sets'];
        $html .= waHtmlControl::getControl(waHtmlControl::INPUT, parent::generateControlName($params, 'value'), $params);
        unset($params['field_type']);
        $params['options'] = [
            'price' => shopSetbcPluginTextHelper::OPTION_PRICE_PRICE,
            'purchase_price' => shopSetbcPluginTextHelper::OPTION_PRICE_PURCHASE_PRICE
        ];
        $params['value'] = ifset($params['action']['source_price']);
        $params['class'] = ['setbc-act-plprice-sets', 'setbc-act-plprice-source-price'];
        if (!in_array(ifset($params['action']['type'], ''), ['+', '%'])) {
            $params['style'] = 'display: none;';
            $params['disabled'] = true;
        }
        $html .= '<span class="setbc-act-plprice-source-price setbc-act-plprice-sets" style="'.ifset($params['style']).'"> '.shopSetbcPluginTextHelper::TEXT_FROM.' </span>';
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, parent::generateControlName($params, 'source_price'), $params);
        unset($params['style'], $params['disabled']);
        $params['options'] = [['value' => '', 'title' => shopSetbcPluginTextHelper::OPTION_PRODUCT_CURRENCY]];
        $currencies = (new shopCurrencyModel())->getCurrencies();
        foreach ($currencies as $currency) {
            $params['options'][] = ['value' => $currency['code'], 'title' => $currency['code']];
        }
        $params['value'] = ifset($params['action']['currency']);
        $params['class'] = ['setbc-act-plprice-sets', 'setbc-act-plprice-currency'];
        if (in_array(ifset($params['action']['type'], ''), ['+', '%']) || $params['action']['act'] == 'del') {
            $params['style'] = 'display: none;';
            $params['disabled'] = true;
        }
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, parent::generateControlName($params, 'currency'), $params);
        return $html;
    }

    protected function getHtmlControlValues($action, &$params)
    {
        $params['class'] = 'setbc-action-act-plprice';
        return parent::getHtmlControlValues($action, $params);
    }

    public function checkAction($action)
    {
        if (
            !ifempty($action['price_id']) ||
            (!isset($action['value']) && $action['act'] != 'del') ||
            (isset($action['value']) && $action['value'] === '')
        ) return false;
        return true;
    }
}