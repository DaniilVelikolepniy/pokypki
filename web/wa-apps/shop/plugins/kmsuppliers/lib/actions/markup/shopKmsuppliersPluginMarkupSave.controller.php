<?php

class shopKmsuppliersPluginMarkupSaveController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        shopKmsuppliersPluginHelper::log('Save markup', 'markup');
        shopKmsuppliersPluginHelper::log(print_r(waRequest::post(), 1), 'markup');

        $type = waRequest::post('type');
        $markup = waRequest::post('markup', 0);
        $auth_user = wa()->getUser();

        $mr = new shopKmsuppliersPluginMarkupRuleModel();
        $mrel = new shopKmsuppliersPluginMarkupRelModel();
        $m = new shopKmsuppliersPluginMarkupModel();

        try {
            $markup_id = $m->insert(
                [
                    'id' => $markup['id'],
                    'name' => trim($markup['name']),
                    'type' => $type,
                    'modification_datetime' => date('Y-m-d H:i:s'),
                    'user_id' => $auth_user->getId(),
                ],
                waModel::INSERT_ON_DUPLICATE_KEY_UPDATE
            );
            if (!$markup_id) {
                shopKmsuppliersPluginHelper::log('Ошибка добавления наценки');
//            $this->errors = 'markup insert error';
                $this->errors = 'Ошибка добавления наценки';

                return;
            }
        } catch (Exception $exception) {
            $this->errors = 'Ошибка добавления наценки';

            shopKmsuppliersPluginHelper::log($exception->getMessage(), 'markup');
            shopKmsuppliersPluginHelper::log($exception->getTraceAsString(), 'markup');

            return;
        }

        $rel_id = waRequest::post('rel_id');
        if (!is_array($rel_id)) {
            $rel_id = [$rel_id];
        }
        $condition = $markup['condition'];
        $condition['value'] = shopKmsuppliersPluginHelper::floatVal($condition['value']);
        $value = shopKmsuppliersPluginHelper::floatVal($markup['value']);
        $insert = [
            'id' => $markup['rule_id'],
            'markup_id' => $markup_id,
            'fix_price' => $markup['rule'] === 'fix_price' ? $value : 0,
            'condition' => json_encode($condition),
            'fix_markup' => $markup['rule'] === 'fix_markup' ? $value : 0,
            'percent_markup' => $markup['rule'] === 'percent_markup' ? $value : 0,
            'min_markup' => !empty($markup['min'])
                ? shopKmsuppliersPluginHelper::floatVal($markup['min'])
                : '',
            'max_markup' => !empty($markup['max'])
                ? shopKmsuppliersPluginHelper::floatVal($markup['max'])
                : '',
            'allow_lower' => !empty($markup['allow_lower']) ? 1 : 0,
            'round' => $markup['round'],
            'round_to' => $markup['round'] ? $markup['round_to'] : '',
            'currency' => !empty($markup['currency']) ? $markup['currency'] : (new shopCurrencyModel())->getPrimaryCurrency(),
        ];

        try {
            $mr->insert($insert, 1);
        } catch (Exception $ex) {
//            $this->errors = 'markup rule insert error';
            $this->errors = 'Ошибка добавления правила для наценки.';
            shopKmsuppliersPluginHelper::log('Ошибка добавления правила для наценки');
            shopKmsuppliersPluginHelper::log($ex->getMessage(), 'markup');
            shopKmsuppliersPluginHelper::log($ex->getTraceAsString(), 'markup');

            return;
        }

        $insert = [];
        foreach ($rel_id as $id) {
            $insert[] = [
                'markup_id' => $markup_id,
                'rel_id' => $id,
            ];
        }
        $mrel->deleteByField('markup_id', $markup_id);
        if (!$mrel->multipleInsert($insert)) {
//            $this->errors = 'markup rel insert error';
            $this->errors = 'Ошибка добавления связи с наценкой';
        }
    }
}
