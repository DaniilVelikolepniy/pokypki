<?php


class shopSetbcPluginActionSet extends shopSetbcPluginAction
{
    protected $model;

    public function __construct($product_ids = null)
    {
        parent::__construct($product_ids);
        $this->model = new shopSetProductsModel();
    }

    protected function applySetSet($action)
    {
        if (isset($action['del_other'])) {
            $this->model->deleteByProducts($this->product_ids);
        }
        $this->model->add($this->product_ids, explode(',', $action['value']));
        $this->checkCorrectClassifiersValues('set', explode(',', $action['value']));
    }

    protected function applySetDel($action)
    {
        foreach (explode(',', $action['value']) as $set_id) {
            $this->model->deleteProducts($set_id, $this->product_ids);
        }
        $this->checkCorrectClassifiersValues('set', explode(',', $action['value']));
    }

    protected function applySetClear($action)
    {
        $this->model->deleteByField('product_id', $this->product_ids);
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $model_set = new shopSetModel();
        $sets = $model_set->getAll();
        foreach ($sets as $set) {
            if ($set['type']) {
                continue;
            }
            $values[] = array(
                'value' => $set['id'],
                'title' => $set['name']
            );
        }
        $params['options'] = $this->sortArray($values, 'title');
        $params['type_value'] = $action['param'];

        $params['control_type'] = 'SetbcMultiValue';
    }
}