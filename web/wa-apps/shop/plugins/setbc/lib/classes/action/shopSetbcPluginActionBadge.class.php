<?php


class shopSetbcPluginActionBadge extends shopSetbcPluginAction
{
    protected $model;

    public function __construct($product_ids = null)
    {
        parent::__construct($product_ids);
        $this->model = new shopProductModel();
    }

    protected function applyBadgeSet($action)
    {
        if (!shopSetbcPluginConditionBadge::checkBadgeValues($action['value'])) {
            return;
        }
        if (shopSetbcPluginHelper::checkInstallPlugin('bdg')) {
            $this->setBdgBadge($action);
        } else {
            $this->model->updateByField(array(
                'id' => $this->product_ids
            ), array(
                'badge' => $action['value']
            ));
        }
    }

    protected function applyBadgeDel($action)
    {
        if (!$badge_ids = shopSetbcPluginConditionBadge::checkBadgeValues($action['value'])) {
            return;
        }
        if (shopSetbcPluginHelper::checkInstallPlugin('bdg')) {
            $this->delBdgBadge($action);
        } else {
            $this->model->updateByField(array(
                'id' => $this->product_ids,
                'badge' => explode(',', $badge_ids)
            ), array(
                'badge' => null
            ));
        }
    }

    protected function applyBadgeClear($action)
    {
        if (!$badge_ids = shopSetbcPluginConditionBadge::checkBadgeValues($action['value'])) {
            return;
        }
        if (shopSetbcPluginHelper::checkInstallPlugin('bdg')) {
            $this->delBdgBadge(array());
        } else {
            $this->model->updateByField(array(
                'id' => $this->product_ids,
                'badge' => explode(',', $badge_ids)
            ), array(
                'badge' => null
            ));
        }
    }

    private function setBdgBadge($action)
    {
        // через модель плагина
        $model_bdg = new shopSetbcPluginBdgProductBadgeModel();
        if (isset($action['del_other'])) {
            $model_bdg->deleteByField('product_id', $this->product_ids);
        }
        $model_bdg->setProductsBadges($this->product_ids, $action['value']);
    }

    private function delBdgBadge($action = null)
    {
        $model_bdg = new shopSetbcPluginBdgProductBadgeModel();
        $model_bdg->delProductsBadges($this->product_ids, ifset($action['value']));
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $badges = shopSetbcPluginHelper::getBages();
        foreach ($badges as $key => $badge) {
            $values[] = array(
                'value' => $key,
                'title' => $badge['name']
            );
        }
        $params['options'] = $this->sortArray($values, 'title');
        $params['control_type'] = 'SetbcMultiValue';
    }
}