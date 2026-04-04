<?php


class shopSetbcPluginConditionQuantity extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $field = $this->escapeData($condition['object'] . '_id');
        if ($condition['cond'] == '>' || $condition['cond'] == '!=') {
            $condition['object'] == 'product' && $condition['stock'] == 'all' ? $table = 'p.' : $table = ':table.';
            $sql_null = ' OR ' . $table . 'count IS NULL';
        } else {
            $sql_null = '';
        }

        if ($condition['stock'] == 'all') {
            if ($field == 'product_id') {
                $this->condition_collection->addWhere('(p.count ' . $condition['cond'] . $this->escapeData($condition['value']) . $sql_null . ')');
            } else {
                $this->condition_collection->addJoin('shop_product_skus', 'p.id=:table.product_id', '(:table.count' . $condition['cond'] . $this->escapeData($condition['value']) . $sql_null . ')');
            }
        } else {
            if (strpos($condition['stock'], '_')) {
                $vstock_id = (int)substr($condition['stock'], 2);
                $model_vstock = new shopVirtualstockStocksModel();
                $stock_ids = implode(',', array_keys($model_vstock->getByField('virtualstock_id', $vstock_id, 'stock_id')));
            } else {
                $stock_ids = $condition['stock'];
            }
            $sql = 'SELECT ps2.product_id FROM (SELECT ps1.product_id, SUM(ps1.count) as sumcount ';
            $sql .= 'FROM (SELECT ps.product_id, ps.sku_id, ps.count FROM shop_product_stocks as ps WHERE ps.stock_id IN(' . shopSetbcPluginHelper::escapeIds($stock_ids) . ')) as ps1 ';
            $sql .= 'GROUP BY ps1.' . $field . ') as ps2 WHERE ps2.sumcount' . $condition['cond'] . $this->escapeData($condition['value']);
            $model_ps = new shopProductStocksModel();
            $product_ids = $model_ps->query($sql)->fetchAll(0, true);
            if ($condition['cond'] == '>') {
                // Получение товаров с остатком "бесконечность" на выбранном складе
                $query = <<<SQL
select distinct ps.product_id from shop_product_skus ps where ps.id not in
(select sps.sku_id from shop_product_stocks sps where sps.stock_id=?)
SQL;
                $null_ids = $model_ps->query($query, [$stock_ids])->fetchAll(0, true);
                $product_ids = array_merge($product_ids, $null_ids);
            }
            if (!$product_ids) {
                $product_ids = $this->null_pids;
            }
            $this->condition_collection->addWhere('(p.id IN(' . shopSetbcPluginHelper::escapeIds($product_ids) . '))');
        }
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $params['options'] = array(
            array('value' => 'product', 'title' => 'Товара'),
            array('value' => 'sku', 'title' => 'Артикула')
        );
        $params['value'] = ifset($condition['object']);
        $html = waHtmlControl::getControl(waHtmlControl::SELECT, 'object', $params);

        $model_stock = new shopStockModel();
        $stocks = $model_stock->getAll('id');
        $values[] = array(
            'value' => 'all',
            'title' => shopSetbcPluginTextHelper::ALL_STOCKS
        );
        foreach ($stocks as $stock) {
            $values[] = array(
                'value' => $stock['id'],
                'title' => $stock['name']
            );
        }
        $shop = wa()->getAppInfo();
        if (version_compare($shop['version'], '7.0.0', '>=')) {
            $model_vstock = new shopVirtualstockModel();
            $vstocks = $model_vstock->getAll('id');
            foreach ($vstocks as $vstock) {
                $values[] = array(
                    'value' => 'v_' . $vstock['id'],
                    'title' => $vstock['name']
                );
            }
        }
        $params['options'] = $values;
        $params['value'] = ifset($condition['stock']);
        $html .= waHtmlControl::getControl(waHtmlControl::SELECT, 'stock', $params);
        return $html;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcNumber', array(
            'shopSetbcPluginHtmlControl',
            'getNumberInputHtmlControl'
        ));
        $params['control_type'] = 'SetbcNumber';
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT),
            array('value' => '>', 'title' => shopSetbcPluginTextHelper::OPTION_MORE),
            array('value' => '<', 'title' => shopSetbcPluginTextHelper::OPTION_LESS)
        );
    }
}