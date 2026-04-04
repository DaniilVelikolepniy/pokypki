<?php

return array(
	'name'          => 'Изображения для категорий 2.0',
	'description'   => 'Удобное управление изображениями для категорий.',
	'img'           => 'img/dirpic.png',
	'vendor'        => 882864,
	'version'       => '2.1.7',
	'rights'        => false,
	'frontend'      => false,
	'shop_settings' => true,
	'handlers'      => array(
		'backend_products'        => 'titleSuffix',
		'category_delete'         => 'clearOnCategoryDelete',
	),
);
