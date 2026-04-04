<?php

abstract class shopSetbcPluginAction extends shopSetbcPluginWorker
{
    protected $rule;
    protected $product_ids;

    public function __construct($product_ids = null)
    {
        parent::__construct();
        $this->product_ids = $product_ids;
        $this->check = 1;
    }

    public function applyAction($action)
    {
        if (ifset($action['act'])) {
            $fname = 'apply' . ucfirst($action['param']) . ucfirst($action['act']);
            $this->$fname($action);
        } else {
            $this->apply($action);
        }
    }

    public function getHtmlControl($type, $count, $action)
    {
        $html = '';
        if(!isset($action['param'])){
            $action['param'] = $type;
        }
        $base_params = array(
            'mode' => ifset($action['mode'], 'action'),
            'control_wrapper' => shopSetbcPluginTextHelper::CONTROL_WRAPPER,
            'counter' => $count,
            'translate' => false,
        );
        $params = $base_params;
        $html .= $this->getPreHtmlControl($action, $params);
        if (isset($params['break'])) {
            return $html;
        }
        $params = $base_params;
        $control_name = 'rule['.$params['mode'].'s][' . $count . ']';
        if (!isset($action['value'])) {
            $action['value'] = null;
        }

        if ($params['options'] = $this->getHtmlControlValues($action, $params)) {
            $params['value'] = ifset($action['act']);
            $params['class'] = ifset($params['class'], '') . ' setbc-action-act';
            $html .= waHtmlControl::getControl(waHtmlControl::SELECT, $control_name . '[act]', $params);
        }

        $params = $base_params;
        $params['value'] = $action['value'];
        $params['control_wrapper'] = shopSetbcPluginTextHelper::CONTROL_WRAPPER_ACTION_VALUES;
        if (in_array(ifset($action['act']), array('clear', 'clearValue', 'delParam'))) {
            $params['disabled'] = 'disabled';
            $params['additionals'][] = 'disabled';
        }
        $params['type_value'] = $type;
        $this->correctBaseHtmlControl($action, $params);
        $control_type = ifset($params['control_type'], waHtmlControl::SELECT);
        $control_name = ifset($params['control_name'], $control_name . '[value]');
        $html .= waHtmlControl::getControl($control_type, $control_name, $params);
        $actions = shopSetbcPluginHelper::getActions();
        $actions['fvalues'] = $actions['feature'];
        if (ifset($params['rbox']) || $actions[$type]['rbox']) {
            $params = $base_params;
            $html .= $this->getPostHtmlControl($action, $params);
        }

        return $html;
    }

    protected function getPreHtmlControl($action, &$params)
    {
        return '';
    }

    protected function getHtmlControlValues($action, &$params)
    {
        $type = $action['param'];
        $options = array();
        $data = shopSetbcPluginHelper::getActions(true);
        $actions = $data['actions'];
        $values = $data['acts'];
        foreach ($actions[$type]['acts'] as $act) {
            $options[] = array('value' => $act, 'title' => $values[$act]);
        }
        return $options;
    }

    protected function getPostHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcCheckboxRight', array(
            'shopSetbcPluginHtmlControl',
            'getCheckboxRightHtmlControl'
        ));
        $params['rtitle'] = shopSetbcPluginTextHelper::RCBOX_ACTION_DELETE;
        $params['value'] = ifset($action['del_other'], false);
        $params['display'] = in_array(ifempty($action['act'], 'set'), array('set'));
        return waHtmlControl::getControl('SetbcCheckboxRight', 'rule['.$params['mode'].'s][' . $params['counter'] . '][del_other]', $params);
    }

    public function checkAction($action)
    {
        if ($action['param'] == 'no_value'
            || !isset($action['value'])
            || (is_string($action['value']) && trim($action['value']) == '')
            || $action['value'] == 'no_value') {
            if (!isset($action['act']) || !in_array($action['act'], array('clear', 'clearValue', 'delParam'))) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param $value
     * @param $accuracy
     * @param bool $up_only
     * @return false|float
     */
    protected function checkRound($value, $accuracy, $up_only = false)
    {
        if (!$accuracy) {
            return $value;
        }
        switch ($accuracy) {
            case 0.1:
                $rounded = round($value, 1);
                break;
            case 1:
                $rounded = round($value);
                break;
            case 10:
                $rounded = round($value, -1);
                break;
            case 100:
                $rounded = round($value, -2);
                break;
            case 0.01:
            default:
                $rounded = round($value, 2);
                break;
        }

        if ($up_only && ($value > $rounded)) {
            $rounded += $accuracy;
        }

        return $rounded;
    }
}