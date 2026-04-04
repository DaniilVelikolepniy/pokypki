<?php

class shopSetbcPluginProcessing
{
    protected $rule_mode;
    protected $check;
    protected $collection;
    protected $condition_collection;
    protected $model_rule;
    protected $model_group;

    public function __construct($rule_mode = null)
    {
        $this->model_rule = new shopSetbcPluginRuleModel();
        $this->model_group = new shopSetbcPluginGroupModel();
        $this->rule_mode = $rule_mode;
        $this->check = 0;
    }

    public function goRule($params = array())
    {
        if (!$rules = $this->model_rule->getRules(ifset($params['rule_id']), $this->rule_mode, ifset($params['group_id']))) {
            return;
        }
        if (waSystemConfig::isDebug()) {
            waLog::log('count($rules): ' . count($rules), shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
            waLog::dump($rules, shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
        }
        $helper = new shopSetbcPluginHelper();
        foreach ($rules as $rule) {
            if (waSystemConfig::isDebug()) {
                waLog::log('<== rule ' . $rule['id'] . ' ==>', shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
                waLog::dump($rule, shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
            }
            $this->check = 1;
            $result[$rule['id']] = 0;
            $product_ids = $this->checkConditions($rule);
            if (!$this->check) {
                $this->updateCheck($rule);
                continue;
            }
            if ($product_ids) {
                if (ifset($rule['actions'], [])) {
                    $this->applyActions($rule, $product_ids, 'actions');
                    $result[$rule['id']] += count($product_ids);
                }
            } else {
                $result[$rule['id']] = false;
            }
            if (ifset($rule['reactions'], [])) {
                $collection = new shopProductsCollection();
                if ($product_ids) {
                    if (isset($rule['exclude_set']) && $rule['exclude_set']) {
                        $exclude_ids = (new shopSetProductsModel())->
                        select('product_id')->
                        where('set_id=?', $rule['exclude_set'])->
                        fetchAll(null, true);
                        $product_ids = array_unique(array_merge($product_ids, $exclude_ids));
                    }
                    $collection->addWhere('p.id NOT IN (' . shopSetbcPluginHelper::escapeIds($product_ids) . ')');
                }
                if ($reProductIds = $this->getCollectionProducts($collection)) {
                    $this->applyActions($rule, $reProductIds, 'reactions');
                    $result[$rule['id']] += count($reProductIds);
                }
            }
            $helper->setLastRunRule($rule['id']);
            $this->updateCheck($rule);
        }
        return $result;
    }

    private function updateCheck($rule)
    {
        if ($this->check != $rule['status']) {
            $this->model_rule->updateById($rule['id'], array('status' => $this->check));
            if (!$this->check) {
                $group = $this->model_group->getById($rule['group_id']);
                waLog::log(sprintf(shopSetbcPluginTextHelper::ATTENTION_RULE, $rule['name'], ifset($group['name'], shopSetbcPluginTextHelper::GROUP_NULL_NAME)), shopSetbcPluginTextHelper::FILE_LOG);
            }
        }
    }

    /**
     * Проверка условий для правила
     *
     * @param array $rule
     * @return array|boolean
     */
    public function checkConditions(array $rule)
    {
        $conditions = $rule['conditions'];
        if (waSystemConfig::isDebug()) {
            waLog::log('<== Start Conditions ==>', shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
        }
        $model_set_products = new shopSetProductsModel();
        if ($rule['merge'] == 'AND') {
            $this->collection = new shopProductsCollection();
            $this->condition_collection = $this->collection;
        } else {
            $this->collection = array();
        }
        foreach ($conditions as $condition) {
            if ($rule['merge'] == 'OR') {
                $this->condition_collection = new shopProductsCollection();
            }

            $ctype = explode('_', $condition['property']);
            $class = 'shopSetbcPluginCondition' . ucfirst($ctype[0]);
            $worker = new $class($this->condition_collection);
            try {
                $worker->checkCondition($worker->escapeData($condition), $ctype);
            } catch (Exception $e) {
                waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                waLog::dump($rule, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                waLog::dump($condition, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                $this->condition_collection->addWhere('p.id=0');
                $this->collection = [0];
                $this->check = 0;
                break;
            }
            $this->check = $worker->check;
            if ($rule['merge'] == 'OR') {
                $this->collection = array_merge($this->collection, $this->getCollectionProducts($this->condition_collection));
            }
        }

        if (is_array($this->collection)) {
            $product_ids = $this->collection;
            $this->collection = new shopProductsCollection();
            $this->collection->addWhere('p.id IN(' . shopSetbcPluginHelper::escapeIds($product_ids) . ')');
        }

        if ($set_id = wa()->getPlugin('setbc')->getSettings('set_id')) {
            if ($no_pids = array_keys($model_set_products->getByField('set_id', $set_id, 'product_id'))) {
                $this->collection->addWhere('(p.id NOT IN(' . shopSetbcPluginHelper::escapeIds($no_pids) . '))');
            }
        }
        if ($rule['exclude_set']) {
            if ($no_pids = array_keys($model_set_products->getByField('set_id', $rule['exclude_set'], 'product_id'))) {
                $this->collection->addWhere('(p.id NOT IN(' . shopSetbcPluginHelper::escapeIds($no_pids) . '))');
            }
        }
        $condition_products = $this->collection->count();
        if (waSystemConfig::isDebug()) {
            waLog::log('collection size: ' . $condition_products, shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
            waLog::log('<== End Conditions ==>', shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
        }
        if ($condition_products) {
            return $this->getCollectionProducts($this->collection);
        } else {
            return false;
        }
    }

    public function applyActions(array $rule, array $product_ids, $mode)
    {
        if (waSystemConfig::isDebug()) {
            waLog::log('<== Start ' . ucfirst($mode) . ' ==>', shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
            waLog::log('count($product_ids) = ' . count($product_ids), shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
        }
        $actions = ifset($rule[$mode], []);

        foreach ($actions as $action) {
            $cname = 'shopSetbcPluginAction' . ucfirst($action['param']);
            $worker = new $cname($product_ids);
            try {
                $worker->applyAction($worker->escapeData($action, false));
            } catch (Exception $e) {
                waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                waLog::dump($rule, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                waLog::dump($action, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
            }
        }
        if (waSystemConfig::isDebug()) {
            waLog::log('<== End ' . ucfirst($mode) . ' ==>', shopSetbcPluginTextHelper::FILE_LOG_DEBUG);
        }
    }

    protected function getCollectionProducts($collection)
    {
        $size_collection = $collection->count();
        $prds = array_keys($collection->getProducts('id', $size_collection));
        return $prds;
    }
}