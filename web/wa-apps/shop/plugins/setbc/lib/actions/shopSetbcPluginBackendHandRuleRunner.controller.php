<?php

class shopSetbcPluginBackendHandRuleRunnerController extends waLongActionController
{

    protected function preInit()
    {
        $post = waRequest::post();
        $errors = array();
        foreach (array('rule_id', 'group_id') as $field) {
            if (!isset($post[$field]) || $post[$field] == '') {
                waLog::log(sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, $field), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                waLog::dump($post, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                $errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, $field);
            }
        }
        if ($errors) {
            echo json_encode(array('errors' => $errors, 'processId' => false));
            return false;
        }
        if ($post['rule_id'] == 'group') {
            $rule_id = null;
            $post['group_id'] == 'all' ? $group_id = null : $group_id = $post['group_id'];
        } else {
            $rule_id = $post['rule_id'];
            $group_id = null;
        }
        $model_rule = new shopSetbcPluginRuleModel();
        if (!$rules = $model_rule->getRules($rule_id, 'hand', $group_id)) {
            $errors[] = shopSetbcPluginTextHelper::ERROR_RULES_TO_RUN_NOT_FOUND;
            echo json_encode(array('errors' => $errors, 'processId' => false));
            return false;
        }
        $this->data['rule_ids'] = array_keys($rules);
        $this->data['total'] = count($rules);
        return true;
    }

    protected function init()
    {
        $this->data['count'] = 0;
        if (!$this->data['rule_ids']) {
            return false;
        }
        return true;
    }

    protected function step()
    {
        $rule_id = $this->data['rule_ids'][$this->data['count']];
        $process = new shopSetbcPluginProcessing('hand');
        $process->goRule(array('rule_id' => $rule_id));
        $helper = new shopSetbcPluginHelper();
        $helper->setLastRunRule($rule_id);
        $this->data['count'] += 1;
        return !$this->isDone();
    }

    protected function info()
    {
        $response = array(
            'processId' => $this->processId,
            'ready' => $this->isDone(),
            'progress' => 0.0,
            'ready' => $this->isDone(),
        );
        $response['progress'] = ($this->data['count'] / $this->data['total']) * 100;
        $response['progress'] = str_replace(',', '.', sprintf('%0.3f%%', $response['progress']));
        echo json_encode($response);
    }

    protected function isDone()
    {
        return $this->data['count'] >= $this->data['total'];
    }

    protected function finish($filename)
    {
        $this->info();
        return true;
    }
}