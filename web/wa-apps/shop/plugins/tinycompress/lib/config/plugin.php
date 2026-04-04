<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

return array(
    'name' => /*_wp*/("Compress JPG and PNG"),
    'description' => /*_wp*/("Optimize JPG and PNG images with TinyPNG service"),
    'img' => 'img/tinycompress.png',
    'vendor' => '969712',
    'version' => '1.1.0',
    'shop_settings' => true,
    'icons' => array(
        16 => 'img/tinycompress.png',
        24 => 'img/tinycompress24.png',
    ),
    'handlers' => array(
        'backend_products' => 'backendProducts',
        'image_thumb' => 'imageThumb',
        'image_save' => 'imageSave',
        'product_delete' => 'productDelete',
        'product_save' => 'productSave',
        'backend_product_edit' => 'backendProductEdit',
    ),
);
