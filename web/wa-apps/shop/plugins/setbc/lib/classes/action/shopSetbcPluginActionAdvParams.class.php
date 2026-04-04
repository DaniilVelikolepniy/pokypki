<?php


class shopSetbcPluginActionAdvParams extends shopSetbcPluginAction
{
    private $model;

    public function __construct($product_ids = null)
    {
        parent::__construct($product_ids);
        $this->model = new shopProductParamsModel();
    }

    protected function applyAdvParamsSet($action)
    {
        foreach ($this->product_ids as $product_id) {
            $this->model->insert(array('product_id' => $product_id, 'name' => $action['param_name'], 'value' => $action['value']), 1);
        }
    }

    protected function applyAdvParamsClearValue($action)
    {
        $this->model->updateByField(array('product_id' => $this->product_ids, 'name' => $action['param_name']), array('value' => ''));
    }

    protected function applyAdvParamsDelParam($action)
    {
        $this->model->deleteByField(['product_id' => $this->product_ids, 'name' => $action['param_name']]);
    }

    protected function applyAdvParamsSetPriceValue($action)
    {
        $model_product = new shopProductModel();
        $model_product_skus = new shopProductSkusModel();
        $sku_ids = array_keys($model_product->getByField(['id' => $this->product_ids], 'sku_id'));
        $skus = $model_product_skus->getById($sku_ids);
        if (ifset($action['rounding']) == '0') {
            $action['rounding'] = 0.01;
        }
        foreach ($skus as $sku) {
            $value = $this->checkRound($sku[$action['value']], ifset($action['rounding'], 0.01), isset($action['up_only']));
            $this->model->insert(array('product_id' => $sku['product_id'], 'name' => $action['param_name'], 'value' => $value), 1);
        }
    }

    protected function applyAdvParamsSetFeatureValue($action)
    {
        $model = new shopProductParamsModel();
        $feature_id = $action['value'];
        $param_name = $action['param_name'];
        if (!$feature = (new shopFeatureModel())->getById($feature_id)) {
            $this->check = 0;
            return;

        }
        $fvalues = shopFeatureModel::getFeatureValues($feature);
        $pfvalues = (new shopProductFeaturesModel())->getByField(['product_id' => $this->product_ids, 'sku_id' => null, 'feature_id' => $action['value']], 'product_id');
        $model->updateByField(['product_id' => $this->product_ids, 'name' => $action['param_name']], ['value' => '']);
        foreach ($this->product_ids as $product_id) {
            $data[] = sprintf('"%s", "%s", "%s"', $product_id, $action['param_name'], str_replace('"','', ifset($fvalues[$pfvalues[$product_id]['feature_value_id']], '')));
        }
        $values = implode('), (', $data);
        try {
            $query = <<<SQL
INSERT INTO shop_product_params (product_id, name, value) VALUES ($values) 
ON DUPLICATE KEY UPDATE product_id=VALUES(product_id), name=VALUES(name), value=VALUES(value)
SQL;

            $model->query($query);
        } catch (Exception $e) {
            waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
            waLog::dump($action, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
        }
    }

    protected function getPreHtmlControl($action, &$params)
    {
        $model_params = new shopProductParamsModel();
        $query = 'select * from shop_product_params group by name';
        $values = [];
        $data = array_keys($model_params->query($query)->fetchAll('name'));
        foreach ($data as $param) {
            $values[] = array('title' => $param, 'value' => $param);
        }
        if (!$params['options'] = $this->sortArray($values, 'title')) {
            waHtmlControl::registerControl('SetbcWarning', array(
                'shopSetbcPluginHtmlControl',
                'getWarningHtmlControl'
            ));
            $control_type = 'SetbcWarning';
            $params['message'] = shopSetbcPluginTextHelper::ERROR_NO_ADV_PARAMS;
            $params['break'] = true;
            return waHtmlControl::getControl($control_type, 'warning', $params);
        }

        $params['value'] = ifset($action['param_name']);

        $html = '<span class="grey">key: </span>' . waHtmlControl::getControl(waHtmlControl::SELECT, 'rule[' . $params['mode'] . 's][' . $params['counter'] . ']' . '[param_name]', $params);
        $html .= '<span class="grey">value</span> ';
        return $html;
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        $params['act'] = $action['act'];
        waHtmlControl::registerControl('SetbcAdvParams', array(
            'shopSetbcPluginHtmlControl',
            'getAdvParamsHtmlControl'
        ));
        $params['action'] = $action;
        $params['control_type'] = 'SetbcAdvParams';
    }

    protected function getHtmlControlValues($action, &$params)
    {
        $params['class'] = 'setbc-action-act-adv-params';
        return parent::getHtmlControlValues($action, $params);
    }

}