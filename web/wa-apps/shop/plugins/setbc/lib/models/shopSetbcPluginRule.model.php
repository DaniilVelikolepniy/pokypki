<?php

class shopSetbcPluginRuleModel extends shopSortableModel
{
    protected $table = 'shop_setbc_rule';

    public function getRules($rule_id = null, $run_mode = null, $group_id = null)
    {
        if ($run_mode && !in_array($run_mode, array(
                'hand',
                'cron'
            ))) {
            return false;
        }
        $where = '';
        if ($rule_id) {
            $where .= 'ssr.id =' . $this->escape($rule_id, 'int') . ' AND ';
        }
        if ($group_id !== null) {
            $where .= 'ssr.group_id =' . $this->escape($group_id, 'int') . ' AND ';
        }
        if ($run_mode) {
            $rule_modes = array(
                'on',
                $run_mode
            );
            $where .= 'ssr.mode IN("' . implode('","', $this->escape($rule_modes)) . '") AND ';
        }
        if (!$where) {
            $where = '1';
        }
        $where = substr($where, 0, strlen($where) - 5);
        $query = 'SELECT ssr.* FROM shop_setbc_rule ssr LEFT JOIN shop_setbc_group ssg ON ssg.id = ssr.group_id WHERE ' . $where . ' ORDER BY ssg.sort, ssr.sort';
        $rules = $this->query($query)->fetchAll('id');
        if (!$rules) {
            return false;
        }

        foreach ($rules as &$rule) {
            $rule = $this->getRuleById($rule['id']);
        }
        return $rules;
    }

    public function getRulesByGroup($group_id = null)
    {
        if ($group_id !== null) {
            $where = 'group_id=' . $group_id;
        } else {
            $where = '1';
        }
        $query = 'SELECT * FROM ' . $this->table . ' WHERE ' . $where . ' ORDER BY group_id, sort ASC';
        $grules = $this->query($query)->fetchAll('group_id', 2);
        $model_rule_operation = new shopSetbcPluginOperationModel();
        $operations = $model_rule_operation->countOperations();
        foreach ($grules as $gid => &$rules) {
            foreach ($rules as &$rule) {
                $rule['actions'] = ifset($operations['actions'][$rule['id']]['cnt'], 0);
                $rule['reactions'] = ifset($operations['reactions'][$rule['id']]['cnt'], 0);
                $rule['conditions'] = ifset($operations['conditions'][$rule['id']]['cnt'], 0);
            }
        }
        return $grules;
    }

    public function saveRule($rule)
    {
        $model_operation = new shopSetbcPluginOperationModel();
        $model_option = new shopSetbcPluginOptionModel();
        $specialChecks = ['price_diff', 'pluginPricex'];

        foreach ($rule['conditions'] as $key => $condition) {
            if (in_array($condition['property'], $specialChecks)) {
                $ctype = explode('_', $condition['property']);
                $class = 'shopSetbcPluginCondition' . ucfirst($ctype[0]);
                try {
                    if ($new_condition = $class::checkConditionValues($condition)) {
                        $rule['conditions'][$key] = $new_condition;
                    } else {
                        unset($rule['conditions'][$key]);
                    }
                } catch (Exception $e) {
                    waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                    waLog::dump($rule, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                    waLog::dump($condition, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                    unset($rule['conditions'][$key]);
                    break;
                }
            } elseif (!$this->checkValue($condition)) {
                unset($rule['conditions'][$key]);
            }
        }
        if (!$rule['conditions']) {
            throw new waException(shopSetbcPluginTextHelper::ERROR_EMPTY_RULE_CONDITION);
        }

        foreach (['actions', 'reactions'] as $mode) {
            if (!ifset($rule[$mode], [])) continue;
            foreach ($rule[$mode] as $key => $action) {
                if ($action['param'] == 'no_value') {
                    unset($rule[$mode][$key]);
                    continue;
                }
                $class_name = 'shopSetbcPluginAction' . ucfirst($action['param']);
                $class = new $class_name();
                if (!$class->checkAction($action)) {
                    unset($rule[$mode][$key]);
                }
            }
        }
        if (!$rule['actions'] && !$rule['reactions']) {
            throw new waException(shopSetbcPluginTextHelper::ERROR_EMPTY_RULE_ACTION);
        }

        if ($rule['data']['id'] == 'new') {
            unset($rule['data']['id']);
            if (wa()->getPlugin('setbc')->getSettings('new_up')) {
                $this->reSort();
                $rule['data']['sort'] = 0;
            } else {
                $rule['data']['sort'] = $this->countAll();
            }
            $rule_id = $this->insert($rule['data']);
        } else {
            $rule_id = $rule['data']['id'];
            $this->updateById($rule_id, $rule['data']);
        }

        $model_operation->deleteByRule($rule_id);
        // Здесь и ниже array_reverse для того, чтоб порядок условий и действий не изменялся после сохранения правила.
        foreach (['conditions', 'actions', 'reactions'] as $mode) {
            if (!ifset($rule[$mode], [])) continue;
            foreach ($rule[$mode] as $action) {
                $action_id = $model_operation->insert(array(
                    'rule_id' => $rule_id,
                    'type' => $mode,
                    'sort' => ifset($action['sort'], 0)
                ));
                $data = array();
                foreach ($action as $name => $value) {
                    if ($name == 'join' && $mode != 'conditions') {
                        continue;
                    }
                    $data[] = array(
                        'operation_id' => $action_id,
                        'name' => $name,
                        'value' => $value
                    );
                }
                $model_option->multipleInsert($data);
            }
        }
    }

    public function reSort()
    {
        $query = 'UPDATE ' . $this->table . ' SET `sort`= `sort`+1 WHERE 1';
        $this->query($query);
    }

    public function getRuleById($rule_id)
    {
        if (!$rule = $this->getById($rule_id)) {
            return false;
        }
        $model_operation = new shopSetbcPluginOperationModel();
        $operations = $model_operation->getOperationByRule($rule['id']);
        $rule += $operations;
        return $rule;
    }

    public function deleteRule($rule_id)
    {
        $model_operation = new shopSetbcPluginOperationModel();
        if ($model_operation->deleteByRule($rule_id)) {
            return $this->deleteById($rule_id);
        } else {
            return false;
        }
    }

    protected function checkValue($condition)
    {
        if ($condition['property'] == 'feature' && (!$condition['feature_id'] || $condition['feature_id'] == 'no_value')) {
            return false;
        }
        if ($condition['property'] == 'no_value' || !isset($condition['value']) || trim($condition['value']) == '' || $condition['value'] == 'no_value') {
            if (isset($condition['cond']) && in_array($condition['cond'], ['EMPTY', 'NOT EMPTY', 'NOT PRESENT', 'DOUBLE'])) {
                return true;
            } else {
                return false;
            }
        }
        return true;
    }
}