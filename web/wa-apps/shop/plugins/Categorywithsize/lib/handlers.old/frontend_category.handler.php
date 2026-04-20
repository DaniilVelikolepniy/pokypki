public function frontendCategory($params)
{
    $category = waRequest::param('category');

    if (empty($category['id'])) {
        return;
    }

    $service = new shopCategorywithsizePluginCategoryService();

    if (!$service->isSizeCategory($category['id'])) {
        return;
    }

    $view = wa()->getView();

    $view->assign('categorywithsize_category_id', (int)$category['id']);

    return $view->fetch(
        wa()->getAppPath('plugins/categorywithsize/templates/ProductScript.html', 'shop')
    );
}