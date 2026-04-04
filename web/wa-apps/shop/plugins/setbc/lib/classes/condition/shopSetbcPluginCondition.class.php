<?php

abstract class shopSetbcPluginCondition extends shopSetbcPluginWorker
{
    protected $condition_collection;
    protected $null_pids;
    const HTML_CONTROL_CLASS = 'setbc-rule-condition-cond';

    public function __construct(&$collection)
    {
        parent::__construct();
        $this->check = 1;
        $this->null_pids = [0];
        $this->condition_collection = $collection;
    }

    abstract protected function check($condition);

    public function getHtmlControl($type, $count, $condition)
    {
        $atype = explode('_', $type);
        if (count($atype) > 1) {
            $type = $atype[0];
            unset($atype[0]);
            $ext = '';
            foreach ($atype as $part) {
                $ext .= $part . '_';
            }
            $condition['ext'] = trim($ext, ' _');
        }
        $base_params = [
            'control_wrapper' => shopSetbcPluginTextHelper::CONTROL_WRAPPER,
            'translate' => false,
            'disabled' => false,
            'ext' => ifset($condition['ext']),
            'mode' => 'condition',
            'counter' => $count
        ];
        waHtmlControl::addNamespace($base_params, array(
            'rule',
            'conditions',
            $count
        ));
        $params = $base_params;
        $html = $this->getPreHtmlControl($condition, $params);
        if (ifempty($params['break'])) {
            return $html;
        }

        $params = $base_params;
        $params['class'] = self::HTML_CONTROL_CLASS;

        if ($conds = $this->getHtmlControlValues($condition, $params)) {
            $control_type = ifset($params['control_type'], waHtmlControl::SELECT);

            if (isset($condition['cond'])) {
                $params['value'] = $condition['cond'];
            }
            if ($conds) {
                $params['options'] = $conds;
            }
            $html .= waHtmlControl::getControl($control_type, 'cond', $params);
        }

        $params = $base_params;
        $params['type_value'] = ifempty($condition['ext']) ? $type . '_' . $condition['ext'] : $type;
        if (isset($condition['cond']) && ($condition['cond'] == 'EMPTY' || $condition['cond'] == 'NOT EMPTY' || $condition['cond'] == 'NOT PRESENT')) {
            $params['disabled'] = true;
        }
        if (isset($condition['value'])) {
            $params['value'] = $condition['value'];
            if (isset($condition['join'])) {
                $params['join'] = $condition['join'];
            }
        } else {
            $params['value'] = null;
        }
        $this->correctBaseHtmlControl($condition, $params);
        $html .= ifset($params['add_html'], '');
        $control_type = ifset($params['control_type'], waHtmlControl::SELECT);
        unset($params['control_type'], $params['add_html']);
        $html .= waHtmlControl::getControl($control_type, 'value', $params);
        return $html;
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        return '';
    }

    protected function getPostHtmlControl($condition, &$params)
    {
        return '';
    }

    public function checkCondition($condition, $params)
    {
        if (ifempty($params[1])) {
            $condition['ext'] = $params[1];
            $fname = 'check' . ucfirst($params[0]) . ucfirst($params[1]);
            $this->$fname($condition);
        } else {
            $this->check($condition);
        }
    }

    /**
     *   Обработка условий по классификаторам
     * @param $condition
     * @throws waException
     */
    protected function conditionClassifiers($condition)
    {
        if (isset($condition['feature_id'])) {
            if (!$ftype = shopSetbcPluginHelper::checkNumericFeature($condition['feature_id'])) {
                if ($ftype = shopSetbcPluginHelper::checkDateFeature($condition['feature_id'])) {
                    $ftype = 'date';
                    $date_to = null;
                    switch ($condition['cond']) {
                        case 'last':
                            $condition['value'] = strtotime(date('Y-m-d')) - 86400 * $condition['value'];
                            $date_to = strtotime(date('Y-m-d'));
                            $condition['cond'] = '>';
                            break;
                        case 'before_last':
                            $condition['value'] = strtotime(date('Y-m-d')) - 86400 * $condition['value'];
                            $condition['cond'] = '<';
                            break;
                        case 'within':
                            $date_to = strtotime(date('Y-m-d')) + 86400 * $condition['value'];
                            $condition['value'] = strtotime(date('Y-m-d'));
                            $condition['cond'] = '>';
                            break;
                        case 'within_after':
                            $condition['value'] = strtotime(date('Y-m-d')) + 86400 * $condition['value'];
                            $condition['cond'] = '>';
                            break;
                        default:
                            if (isset($condition['value'])) {
                                $condition['value'] = strtotime($condition['value']);
                            }
                            break;
                    }
                }
            }
        }
        if (isset($condition['feature_id']) &&
            $ftype &&
            ctype_punct($condition['cond'])) {
            if (!$feature = $this->getSpecialFeature($condition['feature_id'])) {
                throw new waException(sprintf(shopSetbcPluginTextHelper::ERROR_FEATURE_NOT_FOUND, $condition['feature_id']));
            }
            if ($feature['multiple'] && ($condition['cond'] == '>' || $condition['cond'] == '<')) {
                $where = '(:table.feature_id=' . $condition['feature_id'] . ' AND :table.' . $feature['value_field'] . $condition['cond'] . $this->escapeData($condition['value']) . ')';
                if ($ftype === 'date' && $date_to) {
                    $where .= ' AND :table.' . $feature['value_field'] . '<=' . $date_to;
                }
                $tindex = $this->condition_collection->addJoin('shop_product_features', 'p.id = :table.product_id AND :table.feature_id=' . $condition['feature_id']);
                $tindex = $this->condition_collection->addJoin($feature['value_table'], $tindex . '.feature_value_id=:table.id', $where);
            } else {
                $where = '';
                $tindex = $this->condition_collection->addJoin('shop_product_features', 'p.id = :table.product_id AND :table.feature_id=' . $condition['feature_id']);
                if ($ftype === 'date' && $date_to) {
                    $where = 'AND :table.' . $feature['value_field'] . '<=' . $date_to;
                }
                $tindex = $this->condition_collection->addJoin($feature['value_table'], $tindex . '.feature_value_id=:table.id', '(:table.feature_id=' . $condition['feature_id'] . ' AND :table.' . $feature['value_field'] . $condition['cond'] . shopSetbcPluginHelper::escapeIds($condition['value']) . $where . ')');
            }
        } else {
            if ($condition['property'] == 'category' && isset($condition['include_cats']) && $condition['include_cats']) {
                $model_category = new shopCategoryModel();
                $cats = explode(',', $condition['value']);
                if ($condition['join'] == 'OR') {
                    $full_values = array();
                    foreach ($cats as $cat) {
                        $full_values = array_merge($full_values, array_keys($model_category->getTree($cat)));
                    }
                    $condition['value'] = implode(',', $full_values);
                } else {
                    $tmp_condition = $condition;
                    $tmp_condition['join'] = 'OR';
                    foreach ($cats as $cat) {
                        $tmp_condition['value'] = implode(',', array_keys($model_category->getTree($cat)));
                        $data = $this->getMultipleConditionsData($tmp_condition);
                        $this->condition_collection->addWhere('(p.id ' . $data['sql_condition'] . ' (' . $data['product_ids'] . '))');
                    }
                    return;
                }
            }
            $data = $this->getMultipleConditionsData($condition);
            $this->condition_collection->addWhere('(p.id ' . $data['sql_condition'] . ' (' . $data['product_ids'] . '))');
        }
    }

    /**
     *   Формирует условие where для текстовых полей
     *   Обязательные элементы $params:
     *      - table_prefix
     *      - field
     *      - value
     *      - cond
     *      - property
     * @param array $params
     * @return false|string
     */
    protected function formWhereTextfields($params)
    {
        $values = array();
        $where = $like = '';
        if (isset($params['value'])) {
            $params['value'] = $this->escapeData($params['value']);
            if ($params['cond'] !== 'REGEXP') {
                $values = explode('|', $params['value']);
            } else {
                $values = array($params['value']);
            }
        }
        switch ($params['cond']) {
            case '%LIKE%':
                $like = ' LIKE "%%s%"';
                break;
            case 'LIKE%':
                $like = ' LIKE "%s%"';
                break;
            case 'NOT LIKE':
                $like = ' NOT LIKE "%%s%"';
                break;
            case '=':
                $like = ' LIKE "%s"';
                break;
            case 'REGEXP':
                $like = ' REGEXP "%s"';
                break;
        }

        if (!$values && $params['cond'] == 'EMPTY') {
            $where = $params['table_prefix'] . '.' . $params['field'] . ' IS NULL OR LENGTH(TRIM(' . $params['table_prefix'] . '.' . $params['field'] . '))=0';
        } elseif (!$values && $params['cond'] == 'NOT EMPTY') {
            $where = $params['table_prefix'] . '.' . $params['field'] . ' IS NOT NULL AND LENGTH(TRIM(' . $params['table_prefix'] . '.' . $params['field'] . '))>0';
        } elseif ($params['cond'] == 'DOUBLE') {
            switch ($params['property']) {
                case 'sku':
                case 'sku_name':
                case 'skuPluginFields':
                    $table = 'shop_product_skus';
                    $table_field = ifset($params['ext'], $params['property']);
                    break;
                default:
                    $table = 'shop_product';
                    $table_field = $params['field'];
                    break;
            }
            $query = 'SELECT ' . $params['field'] . ' FROM ' . $table . ' WHERE LENGTH(TRIM(' . $table_field . '))>0 GROUP BY ' . $table_field . ' HAVING COUNT(*) > 1';
            $model = new waModel();
            if ($values = $model->query($query)->fetchAll($table_field)) {
                $where = $params['table_prefix'] . '.' . $params['field'] . ' IN(' . shopSetbcPluginHelper::escapeIds(array_keys($values)) . ')';
            } else {
                $where = 'p.id IN ("0")';
            }
        } else {
            foreach ($values as $value) {
                $where .= '(' . $params['table_prefix'] . '.' . $params['field'] . str_replace('%s', $value, $like) . ') OR ';
            }
            $where = mb_substr($where, 0, -4);
        }
        return '(' . $where . ')';
    }

    /**
     * Вычисляет product_ids товаров которые дложны/не должны содержаться в выборке.
     * Предназначена для всех условий со множественным выбором значений (multiple control)
     * Возвращает массив:
     * - sql_condition: IN|NOT IN
     * - prodict_ids: id товаров
     *
     * @param array $condition
     * @return array
     * @throws waDbException
     * @throws waException
     */
    protected function getMultipleConditionsData(array $condition)
    {
        $model_classes = array(
            'category' => 'shopCategoryProductsModel',
            'set' => 'shopSetProductsModel',
            'feature' => 'shopProductFeaturesModel',
            'badge' => 'shopBdgPluginProductBadgeModel',
            'tag' => 'shopProductTagsModel'
        );
        $sql = $sql_feature = '';
        if ($condition['property'] == 'feature') {
            $field = 'feature_value_id';
            $sql_feature = 'AND feature_id=' . $condition['feature_id'];
            $additionals = array('feature_id' => $condition['feature_id']);
            $model_feature = new shopFeatureModel();
            if (!$feature = $model_feature->getById($condition['feature_id'])) {
                throw new waException(sprintf(shopSetbcPluginTextHelper::ERROR_FEATURE_NOT_FOUND, $condition['feature_id']));
            }
        } else {
            $field = $condition['property'] . '_id';
            $additionals = null;
        }
        if (ifset($condition['value']) && $condition['value'] != 'no_value') {
            $this->checkCorrectClassifiersValues($condition['property'], $this->escapeData(explode(',', $condition['value'])), $additionals);
        }
        $model = new $model_classes[$condition['property']]();
        $table = $model->getTableName();

        switch ($condition['cond']) {
            case 'IN':
            case 'NOT IN':
                $sql_condition = $condition['cond'];
                if ($condition['property'] == 'feature' && $feature['selectable']) {
                    foreach (explode(',', $condition['value']) as $fvalue_id) {
                        $ids = $model->getByField(['feature_id' => $condition['feature_id'], 'feature_value_id' => $fvalue_id], 'product_id');
                        if ($condition['join'] == 'OR') {
                            $product_ids = ifset($product_ids, []) + $ids;
                        } else {
                            if (isset($product_ids)) {
                                $product_ids = array_intersect_key($product_ids, $ids);
                            } else {
                                $product_ids = $ids;
                            }
                        }
                    }
                    break;
                }
                $values = explode(',', $condition['value']);
                $sql .= 'SELECT table2.product_id, table2.sumcount FROM (SELECT table1.product_id, COUNT(table1.product_id) as sumcount FROM ';
                $sql .= '(SELECT table3.product_id FROM ' . $table . ' as table3 WHERE table3.' . $field . ' IN(?) %s) as table1 ';
                $sql .= 'GROUP BY table1.product_id) as table2 WHERE ';
                $sql = sprintf($sql, $sql_feature);
                $condition['join'] == 'AND' ? $sql .= 'table2.sumcount=' . count($values) : $sql .= 1;
                $product_ids = $model->query($sql, array($values))->fetchAll('product_id');
                break;
            case 'EMPTY':
            case 'NOT EMPTY':
                $condition['cond'] == 'EMPTY' ? $sql_condition = 'NOT IN' : $sql_condition = 'IN';
                $sql .= 'SELECT table1.product_id FROM ' . $table . ' as table1 WHERE 1 %s GROUP BY table1.product_id';
                $sql = sprintf($sql, $sql_feature);
                $product_ids = $model->query($sql)->fetchAll('product_id');
                break;
        }

        $product_ids = shopSetbcPluginHelper::escapeIds(implode(',', array_keys($this->null_pids + $product_ids)));
        return compact('sql_condition', 'product_ids');
    }
}