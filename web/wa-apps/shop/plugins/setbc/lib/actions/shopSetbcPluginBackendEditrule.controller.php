<?php

class shopSetbcPluginBackendEditruleController extends waJsonController
{

    public function execute()
    {
        $rule_id = waRequest::post('rule_id');
        $group_id = waRequest::post('group_id');
        $view = wa()->getView();
        $template = wa()->getAppPath('/plugins/setbc/templates/edit_rule.html', 'shop');
        $cntrl = new shopSetbcPluginHtmlControl();
        if ($rule_id) {
            $model_sbc_rule = new shopSetbcPluginRuleModel();
            $rule = $model_sbc_rule->getRuleById($rule_id);
            if (!$rule) {
                $this->setError(sprintf(shopSetbcPluginTextHelper::ERROR_RULE_NOT_FOUND, $rule_id));
                return;
            }
            foreach (['conditions', 'actions', 'reactions'] as $type) {
                if ($type == 'conditions') {
                    $field = 'property';
                    $func = 'getConditionHtml';
                } else {
                    $field = 'param';
                    $func = 'getActionHtml';
                }
                $i = 0;
                if(!ifset($rule[$type], [])) continue;
                foreach ($rule[$type] as &$action) {
                    $action['mode'] = trim($type, 's');
                    try {
                        $action['html'] = $cntrl->$func($action[$field], $i, $action);
                    } catch (Exception $e) {
                        waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                        waLog::dump($action, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                        $this->setError($e->getMessage());
                        return;
                    }
                    $i++;
                }
            }
            $group_id = $rule['group_id'];
        } else {
            $rule = false;
        }
        if ($rule) {
            $exclude_set = $rule['exclude_set'];
            $rule_mode = $rule['mode'];
        } else {
            $exclude_set = $rule_mode = false;
        }
        $model_groups = new shopSetbcPluginGroupModel();
        $groups[0] = array('id' => 0, 'name' => shopSetbcPluginTextHelper::GROUP_NULL_NAME);
        $groups = array_merge($groups, $model_groups->getAll());
        $exclude_set_control = waHtmlControl::getControl(waHtmlControl::SELECT, 'rule[data][exclude_set]', array(
            'value' => $exclude_set,
            'options' => shopSetbcPluginHelper::settingsSetList(),
            'title' => shopSetbcPluginTextHelper::EXCLUDE_SET_TITLE,
            'description' => shopSetbcPluginTextHelper::EXCLUDE_SET_DESCRIPTION,
            'description_wrapper' => '<br><span class="hint">%s</span>',
            'control_wrapper' => '<div class="field"><div class="name">%s</div><div class="value">%s%s</div></div>'
        ));
        $rule_mode_control = waHtmlControl::getControl(waHtmlControl::SELECT, 'rule[data][mode]', array(
            'value' => $rule_mode,
            'options' => shopSetbcPluginHelper::getRuleModes(),
            'title' => shopSetbcPluginTextHelper::RULE_MODE_CONTROL_TITLE,
            'description' => shopSetbcPluginTextHelper::RULE_MODE_CONTROL_DESCRIPTION,
            'description_wrapper' => '<br><span class="hint">%s</span>',
            'control_wrapper' => '<div class="field"><div class="name">%s</div><div class="value">%s%s</div></div>'
        ));
        $select_conditions = shopSetbcPluginHelper::getConditions();
        $select_actions = shopSetbcPluginHelper::getActions();
        $view->assign('rule', $rule);
        $view->assign('group_id', $group_id);
        $view->assign('groups', $groups);
        $view->assign('exclude_set_control', $exclude_set_control);
        $view->assign('rule_mode_control', $rule_mode_control);
        $view->assign('select_conditions', $select_conditions);
        $view->assign('select_actions', $select_actions);
        $view->assign('path', wa()->getConfig()
            ->getRootPath());
        $this->response = $view->fetch($template);
    }
}