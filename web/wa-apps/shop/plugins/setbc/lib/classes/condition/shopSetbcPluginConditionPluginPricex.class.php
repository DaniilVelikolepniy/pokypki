<?php
/*
 * @link https://warslab.ru/
 * @author waResearchLab
 * @Copyright (c) 2024 waResearchLab
 */

class shopSetbcPluginConditionPluginPricex extends shopSetbcPluginCondition
{

    protected function check($condition)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('pricex') || !shopPricexIntegrationHelper::isEnabled()) return;
        if ($condition['cond'] === 'empty') {
            $query = <<<SQL
select product_id from shop_pricex_product_price where price_id=i:price_id
SQL;
            if ($exclude_ids = (new waModel())->query($query, $condition)->fetchAll(null, true)) {
                $this->condition_collection->addWhere('p.id NOT IN(' . shopSetbcPluginHelper::escapeIds($exclude_ids) . ')');
            }
        } else {
            $where = ':table.price' . ' ' . $this->escapeData($condition['cond']) . $this->escapeData($condition['value']);
            $this->condition_collection->addJoin('shop_pricex_product_price', 'p.id = :table.product_id', $where);
        }
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcPluginPricexCondition', [
            'shopSetbcPluginConditionPluginPricex',
            'getPluginPricexConditionHtmlControl'
        ]);
        $params['condition'] = $condition;
        $params['control_type'] = 'SetbcPluginPricexCondition';
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        // TODO: Implement getHtmlControlValues() method.
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('pricex') || !shopPricexIntegrationHelper::isEnabled()) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['message'] = sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, 'price');
            $params['break'] = true;
            return waHtmlControl::getControl(
                'SetbcWarning',
                self::generateControlName($params, 'warning'),
                $params);
        }
    }

    public static function checkConditionValues($condition)
    {
        if (
            !$condition['price_id'] ||
            ($condition['cond'] !== 'empty' && !wa_is_int(ifset($condition['value'], 0)))
        ) return false;
        return $condition;
    }

    public static function getPluginPricexConditionHtmlControl($name, $params)
    {
        if (!$prices = shopPricexIntegrationHelper::getPriceTypes()) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['message'] = _wp('В плагине Цены PRO не определена ни одна цена');
            $params['break'] = true;
            return waHtmlControl::getControl(
                'SetbcWarning',
                self::generateControlName($params, 'warning'),
                $params);
        }

        $params['value'] = ifset($params['condition']['price_id']);
        $params['options'] = [['value' => '', 'title' => _wp('Выберите цену')]];
        foreach ($prices as $price) {
            $params['options'][] = ['value' => $price->id, 'title' => $price->name];
        }
        $html = <<<HTML
<span class="gray">Цена</span>&nbsp;
HTML;

        $html .= waHtmlControl::getControl(
            waHtmlControl::SELECT,
            self::generateControlName($params, 'price_id'),
            $params
        );

/*        $params['value'] = ifset($params['condition']['target'], 'product');
        $params['options'] = [
            ['value' => 'product', 'title' => _wp('Товара')],
            ['value' => 'sku', 'title' => _wp('Любого артикула')],
        ];
        $html .= waHtmlControl::getControl(
            waHtmlControl::SELECT,
            self::generateControlName($params, 'target'),
            $params
        );*/

        $params['value'] = ifset($params['condition']['cond'], '=');
        $params['options'] = [
            ['value' => '=', 'title' => _wp('Равна')],
            ['value' => '>', 'title' => _wp('Больше')],
            ['value' => '<', 'title' => _wp('Меньше')],
            ['value' => 'empty', 'title' => _wp('Не присвоена')]
        ];
        $params['class'] = 'setbc-pricex-condition-cond';
        $html .= waHtmlControl::getControl(
            waHtmlControl::SELECT,
            self::generateControlName($params, 'cond'),
            $params
        );

        $params['value'] = ifset($params['condition']['value'], 0);
        $params['field_type'] = 'number';
        $params['class'] = ['short', 'setbc-pricex-condition-value'];
        if ($params['condition']['cond'] === 'empty') $params['class'][] = 'hidden';
        $html .= waHtmlControl::getControl(
            waHtmlControl::INPUT,
            self::generateControlName($params, 'value'),
            $params
        );

        return $html;
    }
}