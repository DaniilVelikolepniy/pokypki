<?php
return array(
    'name'     => 'Размерные категории',
    'img'     => 'img/logo.png',
    'version'  => '1.0',
    'vendor'   => '', //Идентификатор разработчика - надо будет заполнить
    'custom_settings' => false,
    'handlers' =>
    array(
        'product_save' => 'hookProductSave',
        'backend_category_dialog' => 'backendcategorydialog',
        'frontend_category' => 'frontendcategory',
        'frontend_Category' => 'frontendCategory',
        'frontend_nav' => 'frontendnav',
    ),
);
