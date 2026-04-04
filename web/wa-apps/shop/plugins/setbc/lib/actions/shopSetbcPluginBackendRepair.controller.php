<?php

class shopSetbcPluginBackendRepairController extends waJsonController
{
    public function execute()
    {
        $params = waRequest::get();
        foreach ($params as $key => $value) {
            if (in_array($key, ['plugin', 'action'])) continue;
            switch ($key) {
                case 'delRule':
                    if (wa_is_int($value)) {
                        $model_rule = new shopSetbcPluginRuleModel();
                        $model_rule->deleteRule($value);
                        echo 'OK<br>';
                    } else {
                        echo sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'rule_id') . '<br>';
                    }
                    break;
                default:
                    echo sprintf(shopSetbcPluginTextHelper::ERROR_UNKNOWN_PARAM, $key) . '<br>';
            }
        }
    }
}