<?php

class shopKmsuppliersPluginMarkupModel extends waModel
{
    const SKU = 'sku';
    const CATEGORY = 'category';
    const SET = 'set';
    const TYPE = 'type';
    const BRAND = 'brand';
    const ALL = 'all';

    protected $table = 'shop_kmsuppliers_markup';

    /**
     * @var shopKmsuppliersPluginSettings
     */
    private $settings;

    public function getTypesCount()
    {
        return $this->query(
            "SELECT
              m.type type,
              COUNT(mr.rel_id) count
            FROM $this->table m
            LEFT JOIN `shop_kmsuppliers_markup_rel` mr ON mr.`markup_id` = m.`id`
            GROUP BY m.type"
        )->fetchAll('type');
    }

    // order by setting
    public function getMarkupInfo($ids = [])
    {
        if (!$ids) {
            return false;
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        return $this->query(
            "SELECT
              m.name name,
              m.id id,
              m.enabled enabled,
              mr.id rule_id,
              mr.condition 'condition',
              mr.fix_price fix_price,
              mr.percent_markup percent_markup,
              mr.fix_markup fix_markup,
              mr.min_markup min_markup,
              mr.max_markup max_markup,
              mr.round round,
              mr.round_to round_to,
              mr.allow_lower allow_lower,
              mrel.rel_id rel_id
            FROM `shop_kmsuppliers_markup` m
            LEFT JOIN `shop_kmsuppliers_markup_rule` mr ON mr.`markup_id` = m.`id`
            LEFT JOIN `shop_kmsuppliers_markup_rel` mrel ON mrel.`markup_id` = m.`id`
            WHERE m.id IN (s:ids)",
            ['ids' => $ids]
        )->fetchAll();
    }

    /**
     * @param $product shopKmsuppliersPluginProduct
     *
     * @return array
     */
    public function getStructedInfo($product)
    {
        // todo: может как-то кешировать?
        // sort in order stored in settings
        $settings = $this->getSettings();

        $result = array_fill_keys(array_values($settings->getSortedMarkups()), null);

        $markups = [];

        foreach ($result as $type => $v) {
            if (isset($product->{$type}['id'])) {
                $ids = $product->{$type}['id'];
            } elseif (is_array($product->{$type})) {
                $ids = array_keys($product->{$type});
            } else {
                continue;
            }

            $sql = "SELECT
              m.name name,
              m.id id,
              m.type `type`,
              m.enabled `enabled`,
              mr.id rule_id,
              mr.condition `condition`,
              mr.fix_price fix_price,
              mr.percent_markup percent_markup,
              mr.fix_markup fix_markup,
              mr.min_markup min_markup,
              mr.max_markup max_markup,
              mr.round round,
              mr.round_to round_to,
              mr.allow_lower allow_lower,
              mr.currency currency,
              mrel.rel_id rel_id
            FROM `shop_kmsuppliers_markup` m
            LEFT JOIN `shop_kmsuppliers_markup_rule` mr ON mr.`markup_id` = m.`id`
            LEFT JOIN `shop_kmsuppliers_markup_rel` mrel ON mrel.`markup_id` = m.`id`
            WHERE
                m.enabled = 1 
                AND m.type = '{$type}' 
                AND mrel.rel_id IN (s:ids)
            /*GROUP BY m.id*/
            ORDER BY m.id DESC";
            $markups = $this->query($sql, ['ids' => $ids])->fetchAll();

            foreach ($markups as $markup_id => $markup_val) {
                if (!isset($result[$type][$markup_val['id']])) {
                    $result[$type][$markup_val['id']] = [
                        'id'             => $markup_val['id'],
                        'name'           => $markup_val['name'],
                        'type'           => $markup_val['type'],
                        'enabled'        => $markup_val['enabled'],
                        'rule_id'        => $markup_val['rule_id'],
                        'condition'      => json_decode($markup_val['condition'], true),
                        'fix_price'      => $markup_val['fix_price'],
                        'percent_markup' => $markup_val['percent_markup'],
                        'fix_markup'     => $markup_val['fix_markup'],
                        'min_markup'     => $markup_val['min_markup'],
                        'max_markup'     => $markup_val['max_markup'],
                        'round'          => $markup_val['round'],
                        'round_to'       => $markup_val['round_to'],
                        'allow_lower'    => $markup_val['allow_lower'],
                        'currency'       => $markup_val['currency'],
                        'rel_id'         => [],
//                    'rel_id'         => $markup_val['rel_id'],
                    ];
                }
                $result[$type][$markup_val['id']]['rel_id'][] = $markup_val['rel_id'];
            }
        }

        $markups = $this->query(
            "SELECT
              m.name name,
              m.id id,
              m.type `type`,
              m.enabled `enabled`,
              mr.id rule_id,
              mr.condition `condition`,
              mr.fix_price fix_price,
              mr.percent_markup percent_markup,
              mr.fix_markup fix_markup,
              mr.min_markup min_markup,
              mr.max_markup max_markup,
              mr.round round,
              mr.round_to round_to,
              mr.allow_lower allow_lower,
              mr.currency currency,
              mrel.rel_id rel_id
            FROM `shop_kmsuppliers_markup` m
            LEFT JOIN `shop_kmsuppliers_markup_rule` mr ON mr.`markup_id` = m.`id`
            LEFT JOIN `shop_kmsuppliers_markup_rel` mrel ON mrel.`markup_id` = m.`id`
            WHERE (mrel.rel_id = '' AND m.type = 'all' AND m.enabled = 1)
            GROUP BY m.id
            ORDER BY m.id DESC",
            ['ids' => $ids]
        )->fetchAll();

        foreach ($markups as $markup_id => $markup_val) {
            $result['all'][$markup_val['id']] = [
                'id'             => $markup_val['id'],
                'name'           => $markup_val['name'],
                'type'           => $markup_val['type'],
                'enabled'        => $markup_val['enabled'],
                'rule_id'        => $markup_val['rule_id'],
                'condition'      => json_decode($markup_val['condition'], true),
                'fix_price'      => $markup_val['fix_price'],
                'percent_markup' => $markup_val['percent_markup'],
                'fix_markup'     => $markup_val['fix_markup'],
                'min_markup'     => $markup_val['min_markup'],
                'max_markup'     => $markup_val['max_markup'],
                'round'          => $markup_val['round'],
                'round_to'       => $markup_val['round_to'],
                'allow_lower'    => $markup_val['allow_lower'],
                'currency'       => $markup_val['currency'],
                'rel_id'         => $markup_val['rel_id'],
            ];
        }

        return $result;
    }

    private function getSettings()
    {
        if ($this->settings === null) {
            $this->settings = new shopKmsuppliersPluginSettings();
        }

        return $this->settings;
    }
}
