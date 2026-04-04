<?php

class shopSetbcPluginCli extends waCliController
{

    public function execute()
    {
        $params = array();
        $rule_id = waRequest::param('id');
        $group_id = waRequest::param('group');
        if ($rule_id) {
            $params['rule_id'] = $rule_id;
            waLog::log(sprintf(shopSetbcPluginTextHelper::RUN_CRON_RULE_ID, $rule_id), shopSetbcPluginTextHelper::FILE_LOG);
        } elseif (is_numeric($group_id)) {
            $params['group_id'] = $group_id;
            $model_group = new shopSetbcPluginGroupModel();
            $group = $model_group->getById($group_id);
            waLog::log(sprintf(shopSetbcPluginTextHelper::RUN_CRON_GROUP, $group['name']), shopSetbcPluginTextHelper::FILE_LOG);
        } else {
            waLog::log(shopSetbcPluginTextHelper::RUN_CRON_RULES, shopSetbcPluginTextHelper::FILE_LOG);
        }
        try {
            $process = new shopSetbcPluginProcessing('cron');
            $rule_ids = $process->goRule($params);
        } catch (Exception $e) {
            waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG);
            return;
        }
        $helper = new shopSetbcPluginHelper();
        if ($rule_id) {
            $helper->setLastRunRule($rule_id);
        } else {
            foreach ($rule_ids as $id => $rule) {
                $helper->setLastRunRule($id);
            }
        }
        waLog::log(shopSetbcPluginTextHelper::RUN_CRON_END, shopSetbcPluginTextHelper::FILE_LOG);
    }
}