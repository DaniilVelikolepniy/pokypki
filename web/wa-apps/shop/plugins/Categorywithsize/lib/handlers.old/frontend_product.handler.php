public function frontendProduct($params)
{
    if (empty($params['product'])) {
        return;
    }

    $context = new shopCategorywithsizePluginContextStorage();
    $category_id = $context->getCategoryId();

    if (!$category_id) {
        return;
    }

    $service = new shopCategorywithsizePluginCategoryService();
    $settings = $service->getSettings($category_id);

    if (empty($settings) || empty($settings['is_size_category'])) {
        return;
    }

    $resolver = new shopCategorywithsizePluginSkuResolver();

    $sku = $resolver->resolve(
        $params['product'],
        $settings['feature_id'],
        $settings['normalized_size']
    );

    if (!$sku) {
        return;
    }

    $view = wa()->getView();

    $view->assign('categorywithsize_selected_sku_id', (int)$sku['id']);

    return '<script>
        window.categorywithsizeSelectedSkuId = ".(int)$sku['id'].";
    </script>
    <script src="'.wa()->getAppStaticUrl('shop').'plugins/categorywithsize/js/frontend-product.js"></script>';
}