<?php
return [
    'name' => 'Обновление из прайсов поставщиков',
    'description' => 'Обновление цен и наличия из прайс-листов поставщиков',
    'img' => 'img/kmsuppliers.png',
    'version' => '1.5.93',
    'vendor' => 992205,
    'shop_settings' => true,
    'handlers' =>
        [
            '*' => [
                [
                    'event_app_id' => 'shop',
                    'event' => 'kmsuppliers.new_import_prepare',
                    'class' => 'shopKmsuppliersPluginNewImportPrepareListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'product_delete',
                    'class' => 'shopKmsuppliersPluginNewImportPrepareListener',
                    'method' => 'handleProduct',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'product_sku_delete',
                    'class' => 'shopKmsuppliersPluginNewImportPrepareListener',
                    'method' => 'handleSku',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'category_delete',
                    'class' => 'shopKmsuppliersPluginCategoryDeleteListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'set_delete',
                    'class' => 'shopKmsuppliersPluginSetDeleteListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'backend_menu',
                    'class' => 'shopKmsuppliersPluginBackendMenuListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'backend_product_sku_settings',
                    'class' => 'shopKmsuppliersPluginBackendProductSkuSettingsListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'rights.config',
                    'class' => 'shopKmsuppliersPluginRightsConfigListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'backend_product',
                    'class' => 'shopKmsuppliersPluginBackendProductListener',
                    'method' => 'handle',
                ],
                [
                    'event_app_id' => 'shop',
                    'event' => 'backend_order',
                    'class' => 'shopKmsuppliersPluginBackendOrderListener',
                    'method' => 'handle',
                ],
            ],
        ],

];
