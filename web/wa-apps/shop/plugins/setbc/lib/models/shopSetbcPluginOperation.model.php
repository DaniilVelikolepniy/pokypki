<?php

class shopSetbcPluginOperationModel extends waModel
{
    protected $table = 'shop_setbc_rule_operation';

    public function getOperationByRule($rule_id)
    {
        $model_option = new shopSetbcPluginOptionModel();
        $result = array();
        $operations = $this->where('rule_id=?', $rule_id)->order('sort')->fetchAll();
        foreach ($operations as $operation) {
            $options = array();
            $params = $model_option->where('operation_id=' . $this->escape($operation['id'], 'int'))->fetchAll();
            foreach ($params as $param) {
                if(is_array(json_decode($param['value'], true))){
                    $options[$param['name']] = json_decode($param['value'], true);
                } else {
                    $options[$param['name']] = $param['value'];
                }
            }
            $result[$operation['type']][] = $options;
        }
        return $result;
    }

    public function deleteByRule($rule_id)
    {
        $opertaions = $this->getByField('rule_id', $rule_id, 'id');
        $model_options = new shopSetbcPluginOptionModel();
        if ($model_options->deleteByField('operation_id', array_keys($opertaions))) {
            return $this->deleteByField('rule_id', $rule_id);
        } else {
            return false;
        }
    }

    public function countOperations()
    {
        $query = 'select sro.rule_id, count(sro.rule_id) as cnt from ' . $this->table . ' as sro where type="%s" group by rule_id';
        return array(
            'actions' => $this->query(sprintf($query, 'actions'), 2)->fetchAll('rule_id'),
            'reactions' => $this->query(sprintf($query, 'reactions'), 2)->fetchAll('rule_id'),
            'conditions' => $this->query(sprintf($query, 'conditions'), 2)->fetchAll('rule_id')
        );
    }
}