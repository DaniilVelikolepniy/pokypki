<?php

return array(
    'name' => 'Экспорт покупателей в CSV',
    'version' => '1.6.1',
    'vendor' => '1027956',
    'shop_settings' => false,
    'img' => 'img/exportcustomers.png',
    'description' => 'Экспорт покупателей в CSV',
    'handlers' => array(
        'backend_customers_list' => 'backendCustomersListEvent',
    ),
);
