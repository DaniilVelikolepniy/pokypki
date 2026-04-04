<?php

return array(
	'product' => array(
		'title' => 'Товар',
		'controls' => array(
			'product.type' => array(
				'title' => 'Тип товара',
				'type' => 'compare[=;!=]:types'
			),
			'product.main_category' => array(
				'title' => 'Основная категория товара',
				'type' => 'compare[=;!=]:categories'
			),
			'product.in_category' => array(
				'title' => 'Товар находится в категории',
				'type' => 'compare[=;!=]:categories'
			),
			'product.in_set' => array(
				'title' => 'Товар находится в списке',
				'type' => 'compare[=;!=]:sets'
			),
			'product.feature' => array(
				'title' => 'Характеристика товара',
				'type' => 'feature_key:compare[=;!=]:feature_value'
			),
			'product.feature_value' => array(
				'title' => 'Значение характеристики',
				'type' => 'features:compare:input'
			),
			'product.rating' => array(
				'title' => 'Рейтинг товара',
				'type' => 'compare:input'
			),
			'product.skus_count' => array(
				'title' => 'Число артикулов товара',
				'type' => 'compare:input'
			),
			/* 'product.tags_count' => array(
				'title' => 'Число тегов товара',
				'type' => 'compare:input'
			), */
			'product.price' => array(
				'title' => 'Цена товара',
				'type' => 'compare:input'
			),
			'product.min_price' => array(
				'title' => 'Минимальная цена товара',
				'type' => 'compare:input'
			),
			'product.max_price' => array(
				'title' => 'Максимальная цена товара',
				'type' => 'compare:input'
			),
			'product.compare_price' => array(
				'title' => 'Зачеркнутая цена товара',
				'type' => 'compare:input'
			),
			'product.diff_price' => array(
				'title' => 'Разница между зачеркнутой и основной ценой товара',
				'type' => 'compare:input'
			),
			'product.diff_price_percent' => array(
				'title' => 'Разница между зачеркнутой и основной ценой товара в %',
				'type' => 'compare:input'
			),
			'product.any' => array(
				'title' => 'Любой товар',
				'type' => 'any'
			),
		)
	),
	'collections' => array(
		'title' => 'Списки товаров (плагина)',
		'controls' => array(
			'collections.in' => array(
				'title' => 'Товар находится в списке (плагина)',
				'type' => 'compare[=;!=]:collections'
			),
		)
	),
);
