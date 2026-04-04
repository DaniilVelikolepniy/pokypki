<?php
/*
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

return array(
    'name' => /*_wp*/('Pictures like Ali'),
    'description' => /*_wp*/('Assign pictures to features of the goods'),
    'img' => 'img/logo16.png',
    'vendor' => 835071,
    'version' => '1.3',
    'shop_settings' => true,
    'frontend' => false,
    'handlers' => array(
            'backend_product' => 'backendProduct',
            'backend_settings' => 'backendSettings',
            'product_delete' => 'productDelete',
        ),
    );