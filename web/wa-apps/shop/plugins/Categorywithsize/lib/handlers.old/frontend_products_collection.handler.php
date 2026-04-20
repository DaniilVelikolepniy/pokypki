public function frontendProductsCollection(&$params)
{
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

    if (empty($params['products'])) {
        return;
    }

    $resolver = new shopCategorywithsizePluginSkuResolver();

    foreach ($params['products'] as &$product) {
        if (empty($product['skus'])) {
            continue;
        }

        $sku = $resolver->resolve(
            $product,
            $settings['feature_id'],
            $settings['normalized_size']
        );

        if (!$sku) {
            continue;
        }

        $product['price'] = $sku['price'];
        $product['min_price'] = $sku['price'];
        $product['frontend_categorywithsize_sku_id'] = $sku['id'];
    }
}