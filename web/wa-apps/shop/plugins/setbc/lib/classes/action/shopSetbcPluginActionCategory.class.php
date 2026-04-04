<?php

class shopSetbcPluginActionCategory extends shopSetbcPluginAction
{
    protected $model;

    public function __construct($product_ids = null)
    {
        parent::__construct($product_ids);
        $this->model = new shopCategoryProductsModel();
    }

    protected function applyCategorySet($action)
    {
        if (isset($action['del_other'])) {
            $this->model->deleteByProducts($this->product_ids);
        }
        $this->model->add($this->product_ids, explode(',', $action['value']));
        $this->checkCorrectClassifiersValues('category', explode(',', $action['value']));
    }

    protected function applyCategoryDel($action)
    {
        foreach (explode(',', $action['value']) as $category_id) {
            $this->model->deleteProducts($category_id, $this->product_ids);
        }
        $this->checkCorrectClassifiersValues('category', explode(',', $action['value']));
    }

    protected function applyCategorySetBase($action)
    {
        $model_product = new shopProductModel();
        if (isset($action['del_other'])) {
            $category_ids = $model_product->where('id IN (?)', $this->product_ids)->fetchAll('category_id', 2);
            foreach ($category_ids as $category_id => $products) {
                $old_product_ids = array();
                foreach ($products as $product) {
                    $old_product_ids[] = $product['id'];
                }
                $this->model->deleteProducts($category_id, $old_product_ids);
            }
        }
        $this->model->add($this->product_ids, array($action['value']));
        $model_product->updateByField(array('id' => $this->product_ids), array('category_id' => $action['value']));
        $this->checkCorrectClassifiersValues('category', explode(',', $action['value']));
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $model_cat = new shopCategoryModel();
        $cats = $model_cat->getFullTree(null, true);
        foreach ($cats as $cat) {
            $values[] = array(
                'value' => $cat['id'],
                'title' => str_repeat('-', $cat['depth']) . $cat['name']
            );
        }
        $params['options'] = $values;
        $params['control_type'] = 'SetbcMultiValue';
    }
}