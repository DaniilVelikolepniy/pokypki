<?php

class shopKmsuppliersPluginMarkupRuleModel extends waModel
{
    protected $table = 'shop_kmsuppliers_markup_rule';

    public function getRulesForMarkupRule($type)
    {
        $q = "  SELECT
                  m.`id` id,
                  m.`type` type,
                  m.`name` name,
                  m.`user_id` user_id,
                  m.`modification_datetime` modification_datetime,
                  m.`enabled` enabled,
                  mr.`id` rule_id,
                  mr.`condition` 'condition',
                  mr.`fix_price` fix_price,
                  mr.`percent_markup` percent_markup,
                  mr.`fix_markup` fix_markup,
                  mr.`min_markup` min_markup,
                  mr.`max_markup` max_markup,
                  mr.`round` round,
                  mr.`round_to` round_to,
                  mr.`allow_lower` allow_lower,
                  COUNT(mrel.`rel_id`) total,
                  mr.currency currency
                FROM `shop_kmsuppliers_markup` m
                LEFT JOIN $this->table mr ON mr.`markup_id` = m.`id`
                LEFT JOIN `shop_kmsuppliers_markup_rel` mrel ON mrel.`markup_id` = m.`id`
                WHERE m.`type` = s:type
                GROUP BY m.`id`";
        return $this->query($q, array('type' => $type))->fetchAll();
    }
}
