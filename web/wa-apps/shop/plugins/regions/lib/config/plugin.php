<?php

return array(
    'name' => 'SEO-регионы',
    'description' => 'Плагин для масштабирования вашего бизнеса',
    'img' => 'img/regions.png',
    'vendor' => '934303',
    'frontend' => true,
    'shop_settings' => true,
    'importexport' => true,
    'version' => '3.2.5',
    'handlers' => array(
        'seo_fetch_templates' => 'seoFetchTemplatesHandler',
        'seo_fetch_template_helper' => 'seoFetchTemplateHelperHandler',

        'seofilter_fetch_templates' => 'seoFetchTemplatesHandler',
        'seofilter_fetch_template_helper' => 'seoFetchTemplateHelperHandler',

        'frontend_head' => 'frontendHeadHandler',
        'cart_add' => 'cartAddHandler',

        'backend_menu' => 'backendMenuHandler',
        'backend_products' => 'backendProductsHandler',
        'backend_product' => 'backendProductsHandler',

        'rights.config' => 'rightsConfigHandler',

        'sitemap' => 'sitemapHandler',
        'routing' => 'routing',

        'app_sitemap_structure' => 'handleAppSitemapStructure',
        'backend_extended_menu' => 'backendExtendedMenu',
        '*' => [
            [
                'event_app_id' => 'blog',
                'event' => 'backend_assets',
                'method' => 'blogBackendAssets'
            ]
        ]

    )
);
