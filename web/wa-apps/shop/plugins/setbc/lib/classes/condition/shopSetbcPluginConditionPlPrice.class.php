<?php


class shopSetbcPluginConditionPlPrice extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $price_id = (int)$condition['price_id'];
        $where = ':table.price_plugin_' . $price_id . $condition['cond'] . $this->escapeData($condition['value']);
        if ($condition['markup'] != 'any') {
            $where .= ' AND :table.price_plugin_type_' . $price_id . $condition['markup_cond'] . $this->escapeData($condition['markup'], true, true);
        }
        if (isset($condition['currency']) && $condition['currency'] != 'any') {
            $where .= ' AND :table.price_plugin_currency_' . $price_id . '=' . $this->escapeData($condition['currency'], true, true);
        }
        if (isset($condition['source_price']) && $condition['source_price'] != 'any') {
            $where .= ' AND :table.price_plugin_markup_price_' . $price_id . '=' . $this->escapeData($condition['source_price'], true, true);
        }

        $this->condition_collection->addJoin('shop_product_skus', 'p.id = :table.product_id', $where);
    }

    protected function getPreHtmlControl($condition, &$params)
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
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcPlPriceCondition', array(
            'shopSetbcPluginConditionPlPrice',
            'getPlPriceConditionHtmlControl'
        ));
        $params['condition'] = $condition;
        $params['control_type'] = 'SetbcPlPriceCondition';
    }

    public static function getPlPriceConditionHtmlControl($name, $params)
    {
        $html = '<span class="small">' . shopSetbcPluginTextHelper::FIELD_PRICE . ' </span>';
        $params['value'] = ifset($params['condition']['price_id']);
        $params['options'] = [['value' => 'any', 'title' => shopSetbcPluginTextHelper::OPTION_ANY]];

        foreach ((new shopPricePluginModel())->getAll() as $price) {
            $params['options'][] = ['title' => $price['name'], 'value' => $price['id']];
        }
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'price_id'), $params);

        $html .= '<span class="small">' . shopSetbcPluginTextHelper::TEXT_MARKUP_TYPE . '</span> ';
        $params['value'] = ifset($params['condition']['markup_cond']);
        $params['options'] = [
            ['value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY],
            ['value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT],
        ];
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'markup_cond'), $params);

        $params['value'] = ifset($params['condition']['markup']);
        $params['class'] = ['setbc-condition-plprice-markup'];
        $params['options'] = [
            'any' => shopSetbcPluginTextHelper::OPTION_ANY,
            '' => shopSetbcPluginTextHelper::OPTION_PLPRICE_PRICE,
            '%' => shopSetbcPluginTextHelper::OPTION_PLPRICE_PERCENT,
            '+' => shopSetbcPluginTextHelper::OPTION_PLPRICE_PLUS
        ];
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'markup'), $params);
        $params['class'] = [];

        $params['value'] = ifset($params['condition']['cond']);
        $params['options'] = [
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
            array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
            array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
        ];
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'cond'), $params);

        $params['value'] = ifset($params['condition']['value'], 0);
        $params['field_type'] = 'number';
        $params['class'] = 'short';
        $html .= waHtmlControl::getControl(waHtmlControl::INPUT, self::generateControlName($params, 'value'), $params);
        unset($params['field_type']);

        $params['style'] = in_array(ifset($params['condition']['markup']), ['', 'any']) ? '' : 'display:none;';
        $html .= '<span class="small setbc-condition-plprice-currency" style="' . $params['style'] . '">' . shopSetbcPluginTextHelper::TEXT_IN_CURRENCY . ' </span>';
        $params['value'] = ifset($params['condition']['currency']);
        $params['disabled'] = $params['style'] ? true : false;
        $currencies = (new shopCurrencyModel())->getCurrencies();
        foreach ($currencies as $currency) {
            $params['options'][] = ['value' => $currency['code'], 'title' => $currency['code']];
        }
        $params['options'] = [
            'any' => shopSetbcPluginTextHelper::OPTION_ANY,
            '' => shopSetbcPluginTextHelper::OPTION_PRODUCT_CURRENCY,
        ];
        foreach ($currencies as $currency) {
            $params['options'][$currency['code']] = $currency['code'];
        }
        $params['class'] = ['setbc-condition-plprice-currency'];
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'currency'), $params);

        $params['style'] = $params['style'] && ifset($params['condition']['markup'], 'any') != 'any' ? '' : 'display:none;';
        $html .= '<span class="small setbc-condition-plprice-source-price" style="' . $params['style'] . '">' . shopSetbcPluginTextHelper::TEXT_FROM_PRICE . ' </span>';
        $params['value'] = ifset($params['condition']['source_price']);
        $params['options'] = [
            'any' => shopSetbcPluginTextHelper::OPTION_ANY,
            'price' => shopSetbcPluginTextHelper::FIELD_PRICE,
            'purchase_price' => shopSetbcPluginTextHelper::FIELD_PURCHASE_PRICE
        ];
        $params['disabled'] = $params['style'] ? true : false;
        $params['class'] = ['setbc-condition-plprice-source-price'];
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'source_price'), $params);
        return $html;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return false;
    }
}