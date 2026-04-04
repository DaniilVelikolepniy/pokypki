<?php


class shopSetbcPluginConditionBadge extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        if (isset($condition['value']) && $condition['value'] != 'no_value' && !self::checkBadgeValues($condition['value'])) {
            throw new waException();
        }
        if (shopSetbcPluginHelper::checkInstallPlugin('bdg')) {
            // Обработка бейджей от плагина Ярлыки
            $data = $this->checkBdgBadge($condition);
            $this->condition_collection->addWhere('(p.id ' . $data['sql_condition'] . ' (' . $data['product_ids'] . '))');
        } else {
            // Обработка штатных бейджей ShopScript
            $model_product = new shopProductModel();
            if ($condition['cond'] == '=') {
                $this->condition_collection->addWhere('(p.badge="' . $this->escapeData($condition['value']) . '")');
            } elseif ($condition['cond'] == 'IN') {
                $this->condition_collection->addWhere('(p.badge IN(' . shopSetbcPluginHelper::escapeIds($condition['value']) . '))');
            } elseif ($condition['cond'] == 'NOT IN') {
                if (!$pids_no = array_keys($model_product->where('badge="' . $this->escapeData($condition['value']) . '"')
                    ->fetchAll('id'))) {
                    $pids_no = $this->null_pids;
                }
                $this->condition_collection->addWhere('(p.id NOT IN (' . shopSetbcPluginHelper::escapeIds($pids_no) . '))');
                unset($pids_no);
            } else {
                if (!$pids_yes = array_keys($model_product->where('badge IS NULL')
                    ->fetchAll('id'))) {
                    $pids_yes = $this->null_pids;
                }
                $this->condition_collection->addWhere('(p.id IN (' . shopSetbcPluginHelper::escapeIds($pids_yes) . '))');
                unset($pids_yes);
            }
        }
    }

    /**
     * Вычисляет product_ids товаров которые дложны/не должны содержаться в выборке.
     * Возвращает массив:
     * - sql_condition: IN|NOT IN
     * - prodict_ids: id товаров
     *
     * @param array $condition
     * @return array
     */
    protected function checkBdgBadge($condition)
    {
        $model_pb = new shopBdgPluginProductBadgeModel();
        if ($condition['join'] == 'OR' && $condition['cond'] != 'EMPTY') {
            $sql = 'badge_id IN(' . $this->escapeData($condition['value']) . ')';
            $product_ids = $model_pb->where($sql)->fetchAll('product_id');
            $data = array(
                'product_ids' => shopSetbcPluginHelper::escapeIds(array_keys($product_ids) + array(0)),
                'sql_condition' => $condition['cond']
            );
        } else {
            $data = $this->getMultipleConditionsData($condition);
        }
        return $data;
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        if ($params['type_value'] == 'badge' && $params['value'] && !self::checkBadgeValues($params['value'])) {
            $params['value'] = null;
        }
        $params['control_type'] = 'SetbcMultiValue';
        if ($params['disabled']) {
            $params['additionals'][] = 'disabled';
        }
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_ASSIGNED),
            array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_ASSIGNED),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY),
        );
    }

    public static function getValues(){
        $badges = shopSetbcPluginHelper::getBages();
        foreach ($badges as $key => $badge) {
            $values[] = array(
                'value' => $key,
                'title' => $badge['name']
            );
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }

    public static function checkBadgeValues($badge_ids)
    {
        if ($badge_ids == 'no_value') {
            return true;
        }
        if (!is_array($badge_ids)) {
            $badge_ids = explode(',', $badge_ids);
            $is_string = true;
        } else {
            $is_string = false;
        }
        $error = false;
        $badges = shopSetbcPluginHelper::getBages();

        foreach ($badge_ids as $key => &$value) {
            if (!isset($badges[$value])) {
                unset($badge_ids[$key]);
                $error = true;
            }
        }
        if ($error) {
            waLog::log(shopSetbcPluginTextHelper::ATTENTION_BADGE_ID, shopSetbcPluginTextHelper::FILE_LOG);
        }
        if ($is_string) {
            return implode(',', $badge_ids);
        } else {
            return $badge_ids;
        }
    }
}