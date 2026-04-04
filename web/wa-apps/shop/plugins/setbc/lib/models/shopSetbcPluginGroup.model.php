<?php

class shopSetbcPluginGroupModel extends shopSortableModel
{
    protected $table = 'shop_setbc_group';
    protected $sort = 'sort';

    public function deleteById($value, $new_group_id = 0)
    {
        if (!$value) {
            return;
        }
        parent::deleteById($value);
        $model_rule = new shopSetbcPluginRuleModel();
        $model_rule->updateByField('group_id', $value, array('group_id' => $new_group_id));
    }

    public function getById($value)
    {
        if ($value === 0) {
            return array(
                'id' => 0,
                'name' => shopSetbcPluginTextHelper::GROUP_NULL_NAME
            );
        } else {
            return parent::getById($value);
        }
    }
}