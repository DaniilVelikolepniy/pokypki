<?php
return array(
	'on' => array(
		'value' => 1,
		'control_type' => 'checkbox',
		'title' => 'Плагин включен',
		'description' => '</span><p style="margin: 15px 0 0 0;">SEO-страницы создаются в пункте меню "Товары". <a href="?action=products#/seopage/" class="inline-link"><b><i>Перейти к SEO-страницам &rarr;</i></b></a></p><span>'
	),
	
	'assign_all_url_types' => array(
		'value' => 0,
		'control_type' => 'checkbox',
		'title' => 'Роутинг ко всем видам URL страниц',
		'description' => 'Выбрав эту опцию, роутинг для страниц будет определен сразу для всех типов URL страниц (естественный, смешанный и плоский)'
	),
	
	'canonical_product' => array(
		'value' => 0,
		'control_type' => 'checkbox',
		'title' => 'Проставлять тег Link Canonical с подстраниц на страницу товара'
	),
);