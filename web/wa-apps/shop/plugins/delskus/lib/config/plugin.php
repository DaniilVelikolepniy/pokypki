<?php
/*
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

return array(
    'name' => /*_wp*/('Delete skus'),
    'description' => /*_wp*/('Removal of real and virtual skus at a time'),
    'img' => 'img/logo16.png',
    'vendor' => 835071,
    'version' => '1.0.5',
    'shop_settings' => false,
    'frontend' => false,
    'handlers' => array(
            'backend_product' => 'backendProduct',
        ),
    );