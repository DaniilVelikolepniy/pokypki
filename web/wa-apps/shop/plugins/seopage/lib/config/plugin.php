<?php
return array (
	'name' => 'SEO-страницы',
	'img' => 'img/seopage.png',
	'version' => '1.1.0',
	'vendor' => '1015472',
	'frontend' => true,
	'handlers' =>
	array(
		'frontend_head' => 'frontendHead',
		'backend_product' => 'backendProduct',
		'backend_products' => 'backendProducts',
		'frontend_product' => 'frontendProduct',
		'products_collection' => 'productsCollection',
		'routing' => 'routing',
		'sitemap' => 'sitemap'
	),
);
