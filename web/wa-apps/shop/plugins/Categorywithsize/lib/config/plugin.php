<?php

return array(
    'name'        => 'Category With Size',
    'description' => 'Подмена цены и SKU по размерной категории',
    'version'     => '1.0.0',
    'vendor'      => 'demo',
    'handlers'    => array(
        'backend_category_dialog'      => 'backendCategoryDialog',
        'backend_category_save'        => 'backendCategorySave',
        'frontend_products_collection' => 'frontendProductsCollection',
        'frontend_category'            => 'frontendCategory',
        'frontend_product'             => 'frontendProduct',
    ),
);
