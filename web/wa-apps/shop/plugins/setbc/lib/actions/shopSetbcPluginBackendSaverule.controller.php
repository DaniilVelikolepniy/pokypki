<?php

class shopSetbcPluginBackendSaveruleController extends waJsonController
{

    public function execute()
    {
        $post = waRequest::post();
        if (!isset($post['rule'])) {
            $this->setError(sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, 'rule'));
            return;
        } else {
            $rule = $post['rule'];
        }
        if (!isset($rule['conditions'])) {
            $this->setError(shopSetbcPluginTextHelper::ERROR_EMPTY_RULE_CONDITION);
        }
        if (!trim($rule['data']['name'])) {
            $this->setError(shopSetbcPluginTextHelper::ERROR_EMPTY_RULE_NAME);
        }

        if ($this->errors) {
            return;
        }

        /*
         * Первичные проверки на обязательные данные
         */

        if (mb_strlen(trim($rule['data']['description'])) > 256) {
            $rule['data']['description'] = mb_substr(trim($rule['data']['description']), 0, 252) . '...';
        }

        try {
            (new shopSetbcPluginRuleModel())->saveRule($rule);
        } catch (Exception $e) {
            $this->setError($e->getMessage());
        }
    }
}