<?php
/*
 * @link https://warslab.ru/
 * @author waResearchLab
 * @Copyright (c) 2024 waResearchLab
 */

class shopSetbcPluginActionPluginPricex extends shopSetbcPluginAction
{
    public function applyAction($action)
    {
        if (!$this->product_ids) return;
        if (!shopSetbcPluginHelper::checkInstallPlugin('pricex')) return;
        $model = new waModel();
        $break = false;
        $params = [
            'product_ids' => $this->product_ids,
            'offset' => 0,
            'limit' => 1000
        ];
        switch ($action['act']) {
            case 'set':
                $price_id = ifset($action['price_id'], 0);
                $field = ifset($action['source'], 'price');
                $multiplier = ifset($action['multiplier'], 1);
                $diff = ifset($action['diff'], 0);
                $addition = ifset($action['addition'], 0);
                $correctWhere = '';
                if ($action['target'] === 'product') $correctWhere = ' and ps.id=sp.sku_id';
                $query = <<<SQL
select $price_id as price_type_id, ps.id as sku_id, ((ps.$field + $diff) * $multiplier) + $addition as price, sp.currency from shop_product_skus ps join
    shop_product sp on sp.id=ps.product_id
where ps.product_id in (i:product_ids) $correctWhere order by ps.id limit i:limit offset i:offset
SQL;                while (!$break) {
                    if ($items = $model->query($query, $params)->fetchAll()) {
                        if (ifset($action['round'], '0') != '0') {
                            foreach ($items as &$item) {
                                $rp = self::checkRound($item['price'], $action['round'], ifset($action['up_only'], 0) == 1);
                                $item['price'] = wa_is_int($rp) ? (int)$rp : (string)$rp;
                            }
                            unset($item);
                        }
                       shopPricexIntegrationHelper::updatePrices($items);
                    } else $break = true;
                    $params['offset'] += $params['limit'];
                }
                break;
            case 'del':
                $query = <<<SQL
select id from shop_product_skus where product_id in (i:product_ids) order by id limit i:limit offset i:offset
SQL;
                while (!$break) {
                    if ($sku_ids = (new waModel())->query($query, $params)->fetchAll(null, true)) {
                        $delQuery = <<<SQL
delete from shop_pricex_sku_price where price_type_id={$action['price_id']} and sku_id in (i:sku_ids)
SQL;
                        $model->query($delQuery, ['sku_ids' => $sku_ids]);
                    } else $break = true;
                    $params['offset'] += $params['limit'];
                }
                $delQuery = <<<SQL
delete from shop_pricex_product_price where price_type_id={$action['price_id']} and product_id in (i:product_ids)
SQL;
                $model->query($delQuery, ['product_ids' => $this->product_ids]);
                break;
        }
    }

    public function checkAction($action)
    {
        if (!ifempty($action['price_id'])) return false;
        return true;
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcPluginPricexAction', array(
            'shopSetbcPluginActionPluginPricex',
            'getPluginPricexActionHtmlControl'
        ));
        $params['action'] = $action;
        $params['control_type'] = 'SetbcPluginPricexAction';
    }

    public static function getPluginPricexActionHtmlControl($name, $params)
    {
        $params['control_wrapper'] = null;
        $html = ' <span class="small gray">для цены</span> ';
        $prices = shopPricexIntegrationHelper::getStaticPriceTypes();
        $options = [['value' => '', 'title' => _wp('Выберите цену')]];
        foreach ($prices as $price) {
            $options[] = ['value' => $price->id, 'title' => $price->name];
        }
        $params['options'] = $options;
        $params['value'] = ifset($params['action']['price_id'], '');
        $html .= waHtmlControl::getControl(
            waHtmlControl::SELECT,
            self::generateControlName($params, 'price_id'),
            $params
        );

        $div_style = ifset($params['action']['act'], 'set') === 'del' ? 'display:none;' : '';
        $html .= <<<HTML
<span class="setbc-pricex-action-set" style="$div_style"> <span class="small gray"> для </span>
HTML;

        $params['value'] = ifset($params['action']['target']);
        $params['options'] = [
            ['value' => 'product', 'title' => 'Товара'],
            ['value' => 'sku', 'title' => 'Всех артикулов']
        ];
        $html .= waHtmlControl::getControl(
            waHtmlControl::SELECT,
            self::generateControlName($params, 'target'),
            $params
        );

        $html .= '<span class="small gray">присвоить значение </span><span class="large">( ( </span>';

        $params['value'] = ifset($params['action']['source'], 'price');
        $params['options'] = [
            ['value' => 'price', 'title' => _wp('Цена')],
            ['value' => 'compare_price', 'title' => _wp('Зачеркнутая цена')],
            ['value' => 'purchase_price', 'title' => _wp('Закупочная цена')],
        ];
        $html .= waHtmlControl::getControl(
            waHtmlControl::SELECT,
            self::generateControlName($params, 'source'),
            $params
        );

        $html .= '<span class="large"> + </span>';

        $params['value'] = ifset($params['action']['diff'], 0);
        $params['field_type'] = 'number';
        $params['class'] = ['short'];
        $html .= waHtmlControl::getControl(
            waHtmlControl::INPUT,
            self::generateControlName($params, 'diff'),
            $params
        );

        $html .= '<span class="large">) * </span>';

        $params['value'] = ifset($params['action']['multiplier'], 1);
        $params['field_type'] = 'number';
        $params['class'] = ['short'];
        $html .= waHtmlControl::getControl(
            waHtmlControl::INPUT,
            self::generateControlName($params, 'multiplier'),
            $params
        );

        $html .= '<span class="large"> ) + </span>';

        $params['value'] = ifset($params['action']['addition'], 0);
        $params['field_type'] = 'number';
        $params['class'] = ['short'];
        $html .= waHtmlControl::getControl(
            waHtmlControl::INPUT,
            self::generateControlName($params, 'addition'),
            $params
        );

        $html .= '&nbsp;&nbsp;<span class="small grey">' . shopSetbcPluginTextHelper::TEXT_ROUNDING . '</span>';
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'round'),
            [
                'value' => ifset($params['action']['round'], 0),
                'options' => shopSetbcPluginHtmlControl::getRoundValues(),
            ]
        );
        $html .= '&nbsp;';
        $html .= waHtmlControl::getControl(waHtmlControl::CHECKBOX, self::generateControlName($params, 'up_only'),
            ['value' => ifset($params['action']['up_only'], 0)]
        );
        $html .= '<span class="small gray">Только вверх</span>';

        $html .= '</span>';

        return $html;
    }

    protected function getPreHtmlControl($action, &$params)
    {
        $warning = $message = false;
        if (!shopSetbcPluginHelper::checkInstallPlugin('pricex')) {
            $warning = true;
            $message = sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, 'pricex');
        }
        if (!shopPricexIntegrationHelper::getStaticPriceTypes()) {
            $warning = true;
            $message = _wp('Не удалось найти ни одной статичной цены');
        }
        if ($warning) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $params['message'] = $message;
            $params['break'] = true;
            return waHtmlControl::getControl('SetbcWarning', self::generateControlName($params, 'warning'), $params);
        }
    }

    public function getHtmlControlValues($action, &$params)
    {
        $params['options'] = [
            ['value' => 'set', 'title' => 'Установить'],
            ['value' => 'del', 'title' => 'Удалить']
        ];
        $params['class'] = 'setbc-pricex-action-act';
        return $params['options'];
    }
}