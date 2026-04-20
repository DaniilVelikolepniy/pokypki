<?php

class shopCategorywithsizePluginCategoryService
{
    protected $model;

    public function __construct()
    {
        $this->model = new shopCategorywithsizePluginCategoryModel();
    }

    public function getSettings($category_id)
    {
        return $this->model->getById($category_id);
    }

    public function isSizeCategory($category_id)
    {
        $settings = $this->getSettings($category_id);

        return !empty($settings['is_size_category']);
    }

    public function save($category_id, $enabled, $feature_id, $category_name)
    {
        $this->model->replace(array(
            'category_id'      => $category_id,
            'is_size_category' => (int)$enabled,
            'feature_id'       => $feature_id,
            'normalized_size'  => shopCategorywithsizePluginSizeNormalizer::normalize($category_name),
        ));
    }
}