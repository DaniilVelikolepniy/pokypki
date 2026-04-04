<?php

/**
 * Class shopKmsuppliersPluginSupplierAddProductsDialogAction
 */
class shopKmsuppliersPluginSupplierAddProductsDialogAction extends shopKmsuppliersPluginBaseViewAction
{
    /**
     * @throws waException
     */
    public function execute()
    {
        $this->view->assign($this->getVars());
    }

    /**
     * @return array
     * @throws waException
     */
    protected function getVars()
    {
        $prev_category_ids = $this->getPlugin()->getSettings('prev_category_ids');
        $prev_set_ids = $this->getPlugin()->getSettings('prev_set_ids');
        $prev_type_id = $this->getPlugin()->getSettings('prev_type_id');

        $category_model = new shopCategoryModel();
        $categories = $category_model->getFullTree(
            'id, name, depth, parent_id',
            true
        );

        $type_model = new shopTypeModel();
        $types = $type_model->getNames();

        $set_model = new shopSetModel();
        $sets = $set_model->select('*')->where('type = ' . shopSetModel::TYPE_STATIC)->fetchAll();

        return compact('prev_category_ids', 'prev_type_id', 'prev_set_ids', 'categories', 'types', 'sets');
    }
}
