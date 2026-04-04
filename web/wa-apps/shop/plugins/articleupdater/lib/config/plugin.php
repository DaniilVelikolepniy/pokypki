<?php

return array(
	'name' => _wp('Articles'),
	'description' => _wp('Adding and updating product articles'),
	'vendor' => 972278,
	'version' => '3.0.2',
    'webix' => '10.1.4',
	'img' => 'img/icon.png',
	'handlers' => array(
        'rights.config' => 'rightsConfig',
		'backend_menu' => 'backendMenu',
		'product_presave' => 'productPresave',
		'product_save' => 'productSave',
		'backend_products' => 'backendProducts',
        'backend_prod_layout' => 'backendProdLayout',
        'backend_prod_mass_actions' => 'backendProdMassActions',
	)
);
