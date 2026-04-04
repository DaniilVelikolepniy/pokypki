<?php


return array(
    'name' => 'YML Easy Import', 
    'img'  => 'img/logo.png',  
    'description'  => 'Импорт каталога товаров из YML c характеристиками',
    'vendor'       => 942086,
    'version'      => '2.1.2',    
    'importexport' => true,	
    'handlers'     => array(
        'backend_welcome' => 'backendWelcomeHandler'
    )    
);
