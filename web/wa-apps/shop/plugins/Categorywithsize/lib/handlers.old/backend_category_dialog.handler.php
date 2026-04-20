public function backendCategoryDialog($params)
{
    $view = wa()->getView();

    $service = new shopCategorywithsizePluginCategoryService();

    $settings = array();

    if (!empty($params['category']['id'])) {
        $settings = $service->getSettings($params['category']['id']);
    }

    $feature_model = new shopFeatureModel();

    $view->assign(array(
        'settings' => $settings,
        'features' => $feature_model->getAll(),
    ));

    return $view->fetch(
        wa()->getAppPath('plugins/categorywithsize/templates/BackendCategoryField.html', 'shop')
    );
}