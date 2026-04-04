<?php

class shopSetbcPluginBackendRulespageAction extends waViewAction
{

    public function execute()
    {
        $badges = shopSetbcPluginHelper::getBages();
        $model_rule = new shopSetbcPluginRuleModel();
        $model_group = new shopSetbcPluginGroupModel();
        $this->setTemplate(wa()->getAppPath('/plugins/setbc/templates/rulespage.html', 'shop'));
        $this->view->assign('icons', array(
            'on' => 'status-green',
            'off' => 'status-red',
            'hand' => 'hand',
            'cron' => 'clock'
        ));

        $groups[0] = array('id' => 0, 'name' => shopSetbcPluginTextHelper::GROUP_NULL_NAME);
        $groups += $model_group->getAll('id');
        $apps = wa()->getApps(true);
        $this->view->assign('badges', $badges);
        $this->view->assign('grules', $model_rule->getRulesByGroup());
        $this->view->assign('total_rules', $model_rule->countAll());
        $this->view->assign('groups', $groups);
        $this->view->assign('count', 0);
        $this->view->assign('path', wa()->getConfig()->getRootPath());
        $this->view->assign('is_cloud', isset($apps['hosting']) || isset($apps['cloud']));
        $this->view->assign('version', wa()->getPlugin('setbc')->getVersion());
    }
}