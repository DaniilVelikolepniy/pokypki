<?php

class shopCategorywithsizePlugin extends shopPlugin
{
    protected function service()
    {
        return new shopCategorywithsizePluginCategoryService();
    }

    public function backendCategoryDialog($params)
    {
        $view = wa()->getView();

        $category_id = (int)ifset($params['category']['id']);

        $model = new shopCategorywithsizePluginCategoryModel();
        $row = $model->query("
        SELECT * FROM shop_categorywithsize_category
        WHERE category_id = ?
    ", array($category_id))->fetchAssoc();

        // 🔥 ГАРАНТИРОВАННОЕ ПРИВЕДЕНИЕ
        $settings = array(
            'category_id' => $category_id,
            'is_size_category' => !empty($row['is_size_category']) ? 1 : 0,
            'feature_id' => ifset($row['feature_id'])
        );

        $feature_model = new shopFeatureModel();

        $view->assign(array(
            'settings' => $settings,
            'features' => $feature_model->getAll(),
        ));

        return $view->fetch(
            wa()->getAppPath('plugins/categorywithsize/templates/BackendCategoryField.html', 'shop')
        );
    }

    public function backendCategorySave($params)
    {
        $category_id = (int)$params['id'];

        if (!$category_id) {
            return;
        }

        $data = waRequest::post('plugin_categorywithsize', array());

        try {
            $model = new shopCategorywithsizePluginCategoryModel();

            $model->insertOrReplace(array(
                'category_id' => $category_id,
                'is_size_category' => !empty($data['enabled']) ? 1 : 0,
                'feature_id' => ifset($data['feature_id']),
                'normalized_size' => ''
            ));

            waLog::log('SAVE OK: ' . $category_id, 'categorywithsize.log');
        } catch (Exception $e) {
            waLog::log('SAVE ERROR: ' . $e->getMessage(), 'categorywithsize.log');
        }
    }

    public function frontendProductsCollection(&$params)
    {
        return $this->service()->frontendProductsCollection($params);
    }

    public function frontendCategory($params)
    {
        return $this->service()->frontendCategory($params);
    }

    public function frontendProduct($params)
    {
        return $this->service()->frontendProduct($params);
    }
}
