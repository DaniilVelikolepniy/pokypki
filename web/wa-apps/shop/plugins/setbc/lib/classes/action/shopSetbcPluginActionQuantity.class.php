<?php

class shopSetbcPluginActionQuantity extends shopSetbcPluginAction
{
    protected function apply($action)
    {
        if ($stocks = $this->getStocks()) {
            if (!ifset($action['stock_id'])) {
                throw new waException(shopSetbcPluginTextHelper::ACTION_STOCK_ERROR);
            }
        } else {
            if (isset($action['stock_id'])) {
                throw new waException(shopSetbcPluginTextHelper::ACTION_STOCK_ERROR);
            }
        }
        $model_product = new shopProductModel();
        $model_product_skus = new shopProductSkusModel();
        $model = $stocks ? new shopProductStocksModel() : $model_product_skus;
        switch ($action['sku_type']) {
            case 'main':
                $ids = array_keys($model_product->getByField('id', $this->product_ids, 'sku_id'));
                $field = $stocks ? 'sku_id' : 'id';
                break;
            case 'all':
                $ids = $this->product_ids;
                $field = 'product_id';
                break;
            default:
                throw new waException(shopSetbcPluginTextHelper::ACTION_STOCK_ERROR);
        }
        switch ($action['change_type']) {
            case 'set':
                $str_count = '?';
                break;
            case '+':
            case '-':
                $str_count = 'count' . $action['change_type'] . '?';
                break;
            default:
                throw new waException(shopSetbcPluginTextHelper::ACTION_STOCK_ERROR);
        }
        $additional_where = '';
        if ($stocks) {
            if (ifempty($action['null'])) {
                if (isset($action['stock_id']) && $action['stock_id']) {
                    switch ($action['stock_id']) {
                        case 'all':
                            $stock_ids = array_keys($stocks);
                            $sku_stocks = $model->where('1')->fetchAll('stock_id', 2);
                            $skus = (new shopProductSkusModel())->select('id,product_id')->where('product_id in(?)', [$this->product_ids])->fetchAll('id');
                            break;
                        default:
                            $stock_ids = [$action['stock_id']];
                            $query = 'select distinct ps.id, ps.product_id from shop_product_skus ps where ps.%s in(?) and ps.id not in
(select sps1.sku_id from shop_product_stocks as sps1 where sps1.%s in(?) and sps1.stock_id=?)';
                            $query = sprintf($query, $field == 'sku_id' ? 'id' : $field, $field);
                            $skus = $model->query($query, $ids, $ids, $action['stock_id'])->fetchAll('id');
                            break;
                    }
                    $new_data = [];
                    foreach ($stock_ids as $stock_id) {
                        foreach ($skus as $sku) {
                            if (!isset($sku_stocks) || array_search($sku['id'], array_column($sku_stocks[$stock_id], 'sku_id')) === false) {
                                $new_data[] = [
                                    'sku_id' => $sku['id'],
                                    'product_id' => $sku['product_id'],
                                    'stock_id' => $stock_id,
                                    'count' => 0
                                ];
                            }
                        }
                    }
                    if ($new_data) {
                        try {
                            $model->multipleInsert($new_data, ['product_id', 'count']);
                        } catch (waException $e) {
                            waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                            waLog::dump($action, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                        }
                    }
                }
            }

            if (isset($action['stock_id']) && $action['stock_id'] != 'all') {
                if (!isset($stocks[$action['stock_id']])) {
                    waLog::log(shopSetbcPluginTextHelper::ACTION_STOCK_ERROR, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                    waLog::dump($action, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                    throw new waException(shopSetbcPluginTextHelper::ACTION_STOCK_ERROR);
                }
                $additional_where = ' AND stock_id=' . (int)$action['stock_id'];
            }
        } else {
            if (ifempty($action['null'])) {
                $model->updateByField(['count' => null, $field => $ids], ['count' => 0]);
            } else {
                $additional_where = ' AND count IS NOT null';
            }
        }
        $query = sprintf('UPDATE ' . $model->getTableName() . ' SET count=%s WHERE %s IN(?) %s', $str_count, $field, $additional_where);
        $model->query($query, $action['value'], $ids);
        if ($stocks) {
            $query = 'select SUM(s.count) cnt, s.sku_id from shop_product_stocks s where %s in(?) group by s.sku_id';
            $query = sprintf($query, $field);
            if ($sku_counts = $model_product_skus->query($query, [$ids])->fetchAll()) {
                if ($field == 'sku_id') $field = 'id';
                $query = 'UPDATE shop_product_skus SET count = CASE id ';
                foreach ($sku_counts as $sku) {
                    $query .= ' WHEN ' . $sku['sku_id'] . ' THEN ' . $sku['cnt'];
                }
                $query .= ' END WHERE ' . $field . ' IN(i:ids)';
                $model_product_skus->query($query, ['ids' => $ids]);
            }
        }

        foreach ($this->product_ids as $product_id) {
            $model_product->correct($product_id);
        }
    }

    protected function getPreHtmlControl($action, &$params)
    {
        $html = '';
        if ($stocks = $this->getStocks(true)) {
            $params['options'] = $stocks;
            $params['value'] = ifset($action['stock_id']);
            $html .= '<span class="small">' . shopSetbcPluginTextHelper::TEXT_STOCK_IN . ' </span>';
            $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'stock_id'), $params);
        }
        $params['options'] = [
            'main' => shopSetbcPluginTextHelper::OPTION_FOR_SKU_MAIN,
            'all' => shopSetbcPluginTextHelper::OPTION_FOR_SKU_ALL
        ];
        $params['value'] = ifset($action['sku_type']);
        $html .= '<span class="small">' . shopSetbcPluginTextHelper::TEXT_FOR . ' </span>';
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'sku_type'), $params);
        $params['options'] = [
            'set' => shopSetbcPluginTextHelper::OPTION_ACTION_SET,
            '+' => shopSetbcPluginTextHelper::OPTION_ACTION_PLUS,
            '-' => shopSetbcPluginTextHelper::OPTION_ACTION_MINUS
        ];
        $params['value'] = ifset($action['change_type']);
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'change_type'), $params);
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params += [
            'control_type' => waHtmlControl::INPUT,
            'field_type' => 'number',
            'min' => 0,
            'class' => 'short'
        ];
    }

    protected function getPostHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcCheckboxRight', array(
            'shopSetbcPluginHtmlControl',
            'getCheckboxRightHtmlControl'
        ));
        $params['rtitle'] = shopSetbcPluginTextHelper::RCBOX_NULL_VALUES;
        $params['value'] = ifset($action['null'], false);
        $params['display'] = true;
        return waHtmlControl::getControl('SetbcCheckboxRight', self::generateControlName($params, 'null'), $params);
    }

    private function getStocks($is_options = false)
    {
        $stocks = [];
        foreach (shopHelper::getStocks() as $stock_id => $stock) {
            if (wa_is_int($stock_id)) {
                $stocks[$stock_id] = $stock['name'];
            }
        }
        if ($stocks && $is_options) {
            $options = [
                '0' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE,
                'all' => shopSetbcPluginTextHelper::OPTION_ACTIONS_STOCK_ALL
            ];
            $stocks = $options + $stocks;
        }
        return $stocks;
    }

    public function checkAction($action)
    {
        if (wa_is_int($action['value'])) {
            if ($stocks = $this->getStocks()) {
                if (!ifempty($action['stock_id'])) {
                    return false;
                }
            } else {
                if (ifempty($action['stock_id'])) {
                    return false;
                }
            }

        } else {
            return false;
        }
        return true;
    }
}