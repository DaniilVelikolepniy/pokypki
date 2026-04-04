<?php

class shopSetbcPluginBackendActions extends waJsonActions
{

    /**
     * Возвращает (html) вторую часть сроки Условие в зависимости от выбранного значения
     */
    public function propertyAction()
    {
        $post = waRequest::post();
        if (!isset($post['property'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'property');
        } else {
            $property = $post['property'];
        }
        if (!isset($post['count'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'count');
        } else {
            $count = $post['count'];
        }
        if ($this->errors) {
            return;
        }
        unset ($post['property'], $post['count']);
        if ($property == 'feature' && isset($post['feature_id'])) {
            $data = array(
                'feature_id' => $post['feature_id']
            );
        } else {
            $data = $post;
        }
        $atype = explode('_', $property);
        $type = $atype[0];
        unset($atype[0]);
        if ($atype) {
            $data['ext'] = implode('_', $atype);
        }
        $cntrl = new shopSetbcPluginHtmlControl();
        $response['condition'] = $cntrl->getConditionHtml($type, $count, $data);
        if ($property == 'feature' && !isset($post['feature_id'])) {
            $response['select2'] = 'select.setbc-condition-features-list';
        }
        $this->response = $response;
    }

    /**
     * Возвращает (html) вторую часть сроки Действие в зависимости от выбранного значения
     */
    public function paramAction()
    {
        $params = waRequest::post();
        if (!isset($params['param']) || !$params['param']) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'param');
            return;
        }
        if ($params['param'] == 'feature' && ifset($params['subparam']) == 'feature_id') {
            if (!isset($params['sp_value'])) {
                $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'feature_id');
                return;
            }
            $params['feature_id'] = $params['sp_value'];
            $params['param'] = 'fvalues';
            unset($params['subparam'], $params['sp_value']);
        }

        $cntrl = new shopSetbcPluginHtmlControl();
        $response['html'] = $cntrl->getActionHtml($params['param'], $params['count'], $params);
        if (in_array($params['param'], ['feature', 'advParams']) || shopSetbcPluginHelper::getAddonProperty($params['param'], 'action', 'select2')) {
            $response['select2'] = 'select.setbc-action-features-list';
        }
        $this->response = $response;
    }

    /**
     * Возвращает значения полей для контрола Multivalue
     */
    public function setmultivalueAction()
    {
        $post = waRequest::post();
        $cntrl = new shopSetbcPluginHtmlControl();
        $needs_params = array(
            'type_value',
            'join_value',
            'type_id'
        );
        foreach ($needs_params as $param) {
            if (!isset($post[$param])) {
                $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, $param);
            }
        }
        if (!isset($post['value_ids'])) {
            $this->errors[] = shopSetbcPluginTextHelper::ERROR_EMPTY_MULTIVALUE;
        }
        if ($this->errors) {
            return;
        }
        $data = $cntrl->parseMultivalue($post['type_value'], $post['value_ids'], $post['join_value'], $post['type_id']);
        $this->response = $data;
    }

    /**
     * Возвращает (html) первую часть строки с Условем или Действием
     */
    public function addstringAction()
    {
        $templates = array(
            'condition' => 'tr_condition.html',
            'action' => 'tr_action.html',
            'reaction' => 'tr_action.html'
        );
        $post = waRequest::post();
        if (!isset($post['type']) || !$post['type'] || !isset($templates[$post['type']])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'type');
        }
        if (!isset($post['count'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'count');
        }
        if ($this->errors) {
            return;
        }
        $post['type'] == 'condition' ? $var_count = 'ccount' : $var_count = 'acount';
        $select_conditions = shopSetbcPluginHelper::getConditions();
        $select_actions = shopSetbcPluginHelper::getActions();

        $view = wa()->getView();
        $view->assign($var_count, $post['count']);
        $view->assign('select_conditions', $select_conditions);
        $view->assign('select_actions', $select_actions);
        $view->assign('atype', $post['type']);
        $this->response = $view->fetch(wa()->getAppPath('plugins/setbc/templates/' . $templates[$post['type']]));
    }

    /**
     * Получение информации о товарах попадающих под условия правила
     */
    public function inforuleAction()
    {
        if (!$rule_id = waRequest::post('rule_id')) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'rule_id');
            return;
        }
        $model_rule = new shopSetbcPluginRuleModel();
        $count_collection = 0;
        if (!$rule = $model_rule->getRuleById($rule_id)) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_RULE_NOT_FOUND, $rule_id);
        }
        $go = new shopSetbcPluginProcessing();
        try {
            if ($product_ids = $go->checkConditions($rule)) {
                $count_collection = count($product_ids);
            }
        } catch (Exception $e) {
            $this->errors = [$e->getMessage()];
        }
        $setbc_hash = $rule_id . '_' . time();
        wa()->getStorage()->set('shop/setbc/' . $setbc_hash, $product_ids);
        $view = wa()->getView();
        $view->assign('exclude_set', $rule['exclude_set']);
        $view->assign('storage', $setbc_hash);
        $view->assign('count_collection', $count_collection);
        $this->response = $view->fetch(wa()->getAppPath('plugins/setbc/templates/view_products.html'));
    }

    public function partlistproductsAction()
    {
        $post = waRequest::post();
        if (!isset($post['storage'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'storage');
        }
        if (!isset($post['offset'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'offset');
        }
        if ($this->errors) {
            return;
        }
        $storage_key = 'shop/setbc/' . $post['storage'];
        $setbc_hash = wa()->getStorage()->get($storage_key);
        $offset = (int)$post['offset'];
        $options = array(
            'fields' => '*,image_crop_small,sku,sku_count,rating_count,image',
            'products_per_page' => $this->getConfig()->getOption('products_per_page'),
            'offset' => $offset
        );
        if ($setbc_hash) {
            $collection = new shopProductsCollection($setbc_hash);
            $products = $collection->getProducts($options['fields'], $options['offset'], $options['products_per_page']);
            $count_prod = count($setbc_hash);
        } else {
            $products = $count_prod = 0;
        }

        $view = wa()->getView();
        $template = wa()->getAppPath('plugins/setbc/templates/list_products.html');
        $view->assign('products', $products);
        $view->assign('exclude_set', $post['exclude_set']);
        $view->assign('exclude_all', wa()->getPlugin('setbc')
            ->getSettings('set_id'));
        $view->assign('shop_currency', waCurrency::getInfo(wa('shop')->getConfig()
            ->getCurrency(false)));

        $this->response = array(
            'html' => $view->fetch($template),
            'offset' => $offset + $options['products_per_page'],
            'count_prod' => $count_prod
        );
    }

    /**
     * Удаление правила
     */
    public function delruleAction()
    {
        $rule_id = waRequest::post('rule_id');
        if (!$rule_id) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'rule_id');
            return;
        }
        $model = new shopSetbcPluginRuleModel();
        if (!$model->deleteRule($rule_id)) {
            $this->errors[] = shopSetbcPluginTextHelper::ERROR_UNKNOWN;
        }
    }

    /**
     *  Диалог перемещения правил в группу
     */
    public function dialogMoveRuleAction()
    {
        $ids = waRequest::post('rule_ids');
        $group_id = waRequest::post('group_id');
        if (!$ids) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'rule_ids');
        }
        if ($group_id === null) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'group_id');
        }
        if ($this->errors) {
            return;
        }

        $model_group = new shopSetbcPluginGroupModel();
        $groups = $model_group->getAll('id');
        $view = wa()->getView();
        $template = wa()->getAppPath('plugins/setbc/templates/dialogMoveRules.html');
        $view->assign('group_id', $group_id);
        $view->assign('rule_ids', implode(',', $ids));
        $view->assign('count', count($ids));
        $view->assign('groups', $groups);
        $this->response = $view->fetch($template);
    }

    /**
     *   Перемещение правил в группу
     */
    public function moveRulesAction()
    {
        $post = waRequest::post();
        $requirements = array('group_id', 'rule_ids');
        foreach ($requirements as $field) {
            if (!isset($post[$field])) {
                $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, $field);
            }
        }
        if ($this->errors) {
            return;
        }
        $rule_ids = explode(',', $post['rule_ids']);
        $model_rule = new shopSetbcPluginRuleModel();
        try {
            $model_rule->updateById($rule_ids, array('group_id' => $post['group_id']));
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
        }
    }

    /**
     *   Возвращает html диалога редактирования группы правил
     */
    public function editGroupAction()
    {
        $group_id = waRequest::post('group_id');
        $group = array();
        $model_group = new shopSetbcPluginGroupModel();
        if ($group_id && !$group = $model_group->getById($group_id)) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_GROUP_NOT_FOUND, $group_id);
            return;
        }
        $view = wa()->getView();
        $template = wa()->getAppPath('plugins/setbc/templates/dialogEditGroup.html');
        $view->assign('group', $group);
        $this->response = $view->fetch($template);
    }

    /**
     *   Удаление группы правил
     */
    public function deleteGroupAction()
    {
        $group_id = waRequest::post('group_id');
        $action = waRequest::post('action');
        if (!$group_id) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'group_id');
            return;
        }
        $model_group = new shopSetbcPluginGroupModel();
        if ($action !== null) {
            $model_rule = new shopSetbcPluginRuleModel();
            if ($action == 'del') {
                $model_rule->deleteByField(array('group_id' => $group_id));
            } else {
                $model_rule->updateByField('group_id', $group_id, array('group_id' => $action));
            }
            $model_group->deleteById($group_id);
        } else {
            $model_rule = new shopSetbcPluginRuleModel();
            $count = $model_rule->countByField(array('group_id' => $group_id));
            if ($count) {
                $view = wa()->getView();
                $template = wa()->getAppPath('plugins/setbc/templates/dialogDeleteGroup.html');
                $groups = $model_group->getAll('id');
                unset($groups[$group_id]);
                $view->assign('group_id', $group_id);
                $view->assign('groups', $groups);
                $view->assign('count', $count);
                $this->response['dialog'] = $view->fetch($template);
                $this->response['count'] = $count;
            } else {
                $model_group->deleteById($group_id);
            }
        }
    }

    /**
     *   Сохранение информации о группе правил
     */
    public function saveGroupAction()
    {
        $data = waRequest::post();
        $model_group = new shopSetbcPluginGroupModel();
        $model_group->insert($data, 1);
    }

    public function sortGroupAction()
    {
        $post = waRequest::post();
        if (!isset($post['sorted'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'sorted');
            return;
        }
        $model = new shopSetbcPluginGroupModel();
        foreach ($post['sorted'] as $value => $id) {
            $result = $model->updateById($id, array(
                'sort' => $value
            ));
        }
    }

    public function sortRuleAction()
    {
        $post = waRequest::post();
        if (!isset($post['sorted'])) {
            $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'sorted');
            return;
        }
        $model = new shopSetbcPluginRuleModel();
        foreach ($post['sorted'] as $value => $id) {
            $result = $model->updateById($id, array(
                'sort' => $value
            ));
        }
    }

    public function excludefromruleAction()
    {
        $post = waRequest::post();
        $need_attr = array(
            'rule_id',
            'pid'
        );
        foreach ($need_attr as $attr) {
            if (!isset($post[$attr])) {
                $this->errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, $attr);
            }
        }
        if ($this->errors) {
            return;
        }
        $model_set = new shopSetProductsModel();
        if ($post['rule_id'] == 'all') {
            if (!$set_id = wa()->getPlugin('setbc')->getSettings('set_id')) {
                $this->errors[] = shopSetbcPluginTextHelper::ERROR_SETTINGS_SET;
            }
        } else {
            $model_rule = new shopSetbcPluginRuleModel();
            $rule = $model_rule->getRuleById($post['rule_id']);
            if (!$set_id = $rule['exclude_set']) {
                $this->errors[] = shopSetbcPluginTextHelper::ERROR_SETTINGS_SET;
            }
        }
        if ($this->errors) {
            return;
        }
        $model_set->add(array(
            $post['pid']
        ), array(
            $set_id
        ));
        return;
    }

}