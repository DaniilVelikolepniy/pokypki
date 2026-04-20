<?php

class shopCategorywithsizePluginBackendSaveController extends waJsonController
{
    public function execute()
    {
        $category_id = waRequest::post('category_id', null, waRequest::TYPE_INT);

        if (!$category_id) {
            $this->errors[] = 'Category ID not found';
            return;
        }

        $plugin_data = waRequest::post('plugin_categorywithsize', array());

        $category_model = new shopCategoryModel();
        $category = $category_model->getById($category_id);

        if (!$category) {
            $this->errors[] = 'Category not found';
            return;
        }

        $service = new shopCategorywithsizePluginCategoryService();
        $service->save(
            $category_id,
            !empty($plugin_data['enabled']),
            ifset($plugin_data['feature_id']),
            $category['name']
        );

        $this->response = array(
            'status' => 'ok',
        );
    }
}