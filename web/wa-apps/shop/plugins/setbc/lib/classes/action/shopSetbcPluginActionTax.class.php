<?php


class shopSetbcPluginActionTax extends shopSetbcPluginAction
{
    private $model;

    public function __construct($product_ids = null)
    {
        parent::__construct($product_ids);
        $this->model = new shopProductModel();
    }

    protected function applyTaxSet($action)
    {
        $this->model->updateById($this->product_ids, array('tax_id' => $action['value']));
    }

    protected function applyTaxDel($action)
    {
        $this->model->updateByField(array('id' => $this->product_ids, 'tax_id' => $action['value']), array('tax_id' => 0));
    }

    protected function applyTaxClear($action)
    {
        $action['value'] = 0;
        $this->model->updateById($this->product_ids, array('tax_id' => $action['value']));
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        $model_tax = new shopTaxModel();
        foreach ($model_tax->getAll('id') as $tax) {
            $values[] = array(
                'value' => $tax['id'],
                'title' => $tax['name']
            );
        }
        $params['options'] = $this->sortArray($values, 'title');
        $params['control_type'] = waHtmlControl::SELECT;
    }
}