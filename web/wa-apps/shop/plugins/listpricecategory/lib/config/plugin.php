<?php

return array(
    'name' => _wp('Установка зачеркнутых цен всей категории'),
    'description' => _wp('Установка зачеркнутых цен категории в процентах'),
    'version' => '1.4.1',
    'img'=>'img/listpricecategory.png',
    'vendor' => '992512',
    'handlers' => array(
        'backend_products' => 'backendProducts',
    ),
);

