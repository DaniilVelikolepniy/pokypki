<?php

class shopSeopagePluginPageActions extends shopSeopagePluginActions
{
	public static $vars = array(
		array(
			'var' => '$wa->shop->badgeHtml($product.code)',
			'description' => 'Отображает наклейку указанного товара (объекта $product)'
		),
		array(
			'var' => '$wa->shop->compare()',
			'description' => 'Возвращает массив товаров, в данный момент находящихся в списке товаров для сравнения'
		),
		array(
			'var' => '$product',
			'description' => 'Класс <a target="_blank" href="https://developers.webasyst.ru/apps/shop-script/shopProduct/">shopProduct</a>, содержащий информацию о товаре'
		),
		array(
			'subfield' => true,
			'var' => '$product->upSelling($limit, $available_only)',
			'description' => 'Возвращает массив предложений аналогичных товаров (upselling) для данного товара.<br><strong>$limit</strong> (по умолчанию: <em>5</em>) ограничивает количество возвращаемых товаров.<br><strong>$available_only</strong> (по умолчанию: <em>false</em>) исключает из результатов товары, отсутствующие на складе. По умолчанию отсутствующие товары не пропускаются.'
		),
		array(
			'subfield' => true,
			'var' => '$product->crossSelling($limit, $available_only)',
			'description' => 'Возвращает массив предложений для перекрестных продаж (cross-selling) данного товара.<br><strong>$limit</strong> (по умолчанию: <em>5</em>) ограничивает количество возвращаемых товаров.<br><strong>$available_only</strong> (по умолчанию: <em>false</em>) исключает из результатов товары, отсутствующие на складе. По умолчанию отсутствующие товары не пропускаются.'
		),
		array(
			'subfield' => true,
			'var' => '$product.id',
			'description' => 'ID товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.name',
			'description' => 'Наименование товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.summary',
			'description' => 'Краткое описание товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.description',
			'description' => 'Описание товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.rating',
			'description' => 'Средняя оценка покупателей (действительное число от 0 до 5)'
		),
		array(
			'subfield' => true,
			'var' => '$product.meta_title',
			'description' => 'Заголовок страницы'
		),
		array(
			'subfield' => true,
			'var' => '$product.meta_keywords',
			'description' => 'META Keywords'
		),
		array(
			'subfield' => true,
			'var' => '$product.meta_description',
			'description' => 'META Description'
		),
		array(
			'subfield' => true,
			'var' => '$product.price',
			'description' => 'Цена товара (число)'
		),
		array(
			'subfield' => true,
			'var' => '$product.price|wa_currency:$product.currency',
			'description' => 'Отформатированная цена товара в соответствии с валютой'
		),
		array(
			'subfield' => true,
			'var' => '$product.skus',
			'description' => 'Массив артикулов товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.images',
			'description' => 'Массив изображений товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.categories',
			'description' => 'Массив категорий товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.tags',
			'description' => 'Массив тегов товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.pages',
			'description' => 'Массив информационных страниц товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.features',
			'description' => 'Массив значений характеристик товара'
		),
		array(
			'subfield' => true,
			'var' => '$product.reviews',
			'description' => 'Массив отзывов о товаре'
		),
		array(
			'var' => '$wa->shop->productImgHtml($product, $size, $attributes = array())',
			'description' => 'Отображает основное изображение товара из объекта <b>$product</b>'
		),
		array(
			'var' => '$wa->shop->productImgUrl($product, $size)',
			'description' => 'Возвращает адрес основного изображения товара из объекта <b>$product</b>'
		),
		array(
			'var' => '$wa->shop->products(<em>search_conditions</em>[,<em>offset</em>[, <em>limit</em>[, <em>options</em>]]])',
			'description' => 'Возвращает массив товаров в соответствии с критериями поиска, например, <em>"tag/new"</em>, <em>"category/12"</em>, <em>"id/1,5,7"</em>, <em>"set/1"</em> или <em>"*"</em> для всего списка товаров. Необязательный параметр <em>options</em> используется для включения в результат дополнительных характеристик товаров, например, <em>["params" =&gt; 1]</em>'
		),
		array(
			'var' => '$wa->shop->productsCount(<em>search_conditions</em>)',
			'description' => 'Возвращает количество товаров, соответствующих указанному заданному критерию поиска, например, <em>"tag/new"</em>, <em>"category/12"</em>, <em>"id/1,5,7"</em>, <em>"set/1"</em> или <em>"*"</em> для всего списка товаров'
		),
		array(
			'var' => '$wa->shop->settings("<em>option_id</em>")',
			'description' => 'Возвращает значение поля настроек магазина по <em>option_id</em>, например: "name", "email", "country"	'
		),
	);

	public function helpAction()
	{
		$this->view->assign('vars', self::$vars);
	}

	public function editAction()
	{
		$id = waRequest::get('id', 0, 'int');
		$page_model = new shopSeopagePageModel();

		if($page = $page_model->getPage($id)) {
			$page_model->workupPageRules($page, true);

			$this->view->assign('page', $page);

			$url = shopSeopagePlugin::getPreviewUrl();

			$this->view->assign('url', $url);

			$this->view->assign('form_action', 'save');
		} else {
			$error = <<<HTML
<div class="block double-padded align-center blank">
	<br><br><br><br>
	<span class="gray large">
		Страница не найдена.
	</span>
	<div class="clear-left"></div>
</div>
HTML;
			$this->setTemplate('string:' . $error);
		}
	}

	private function prepareModels()
	{
		$this->rule_model = new shopSeopageRuleModel();
		$this->page_model = new shopSeopagePageModel();
		$this->page_content_model = new shopSeopagePageContentModel();
	}

	private function prepareFields()
	{
		$this->backend_name = waRequest::post('backend_name');
		$this->rule_id = waRequest::post('rule_id', 0, 'int');

		$this->name = waRequest::post('name');
		$this->use_smarty_in_name = waRequest::post('use_smarty_in_name') ? true : false;
		$this->use_link_canonical = waRequest::post('use_link_canonical') ? true : false;
		$this->status = waRequest::post('status') ? true : false;
		$this->url = waRequest::post('url');

		$this->title = waRequest::post('title');
		$this->keywords = waRequest::post('keywords');
		$this->description = waRequest::post('description');

		$this->no_mobile = waRequest::post('no_mobile') ? true : false;

		$this->sitemap = waRequest::post('sitemap') ? true : false;
		$this->lastmod = waRequest::post('lastmod');
		$this->changefreq = waRequest::post('changefreq');
		$this->priority = waRequest::post('priority', 0, 'int');

		$this->content = waRequest::post('content');
	}

	private function checkFields()
	{
		if(!empty($this->lastmod)) {
			$dt = DateTime::createFromFormat("Y-m-d H:i:s", $this->lastmod);
			if($dt === false || array_sum($dt->getLastErrors())) {
				$this->setError('Дата последнего изменения страницы указана неверно', 'not-correct-lastmod');
				return false;
			}
		}

		if(!empty($this->priority)) {
			if(intval($this->priority) < 0 || intval($this->priority) > 100) {
				$this->setError('Приоритет для Sitemap.xml может быть от 0 до 100', 'not-correct-priority');
				return false;
			}
		}

		if(!$this->backend_name) {
			$this->setError('Укажите внутреннее название страницы', 'no-backend-name');
			return false;
		}
		if(!$this->rule_id) {
			$this->setError('Установите правила показа страницы', 'no-rule-id');
			return false;
		} else {
			$this->rule = $this->rule_model->getById($this->rule_id);

			if(!$this->rule) {
				$this->setError('Правило не найдено. Возможно, оно было удалено', 'no-rule');
				return false;
			}
		}

		if(!$this->name) {
			$this->setError('Укажите название страницы', 'no-name');
			return false;
		}
		if(!$this->url) {
			$this->setError('Укажите URL страницы', 'no-name');
			return false;
		}

		if(!preg_match('/^[a-zA-Z0-9_\-]+$/', $this->url)) {
			$this->setError('URL страницы указан некорректно', 'no-name');
			return false;
		}

		if(!$this->content) {
			$this->setError('Отсутствует содержимое страницы', 'no-content');
			return false;
		}

		return true;
	}

	public function prepareActions()
	{
		$this->setJson();
		$this->prepareModels();
		$this->prepareFields();
	}

	public function newAction()
	{
		$this->prepareActions();

		if(!$this->checkFields())
			return false;

		$edit_datetime = date('Y-m-d H:i:s');

		$page = array(
			'edit_datetime' => $edit_datetime,
			'name' => $this->backend_name,
			'rule_id' => $this->rule_id,
			'status' => $this->status,
			'sitemap' => $this->sitemap,
			'no_mobile' => $this->no_mobile,
		);

		if($this->sitemap) {
			$page['lastmod'] = $this->lastmod;
			$page['changefreq'] = $this->changefreq;
			$page['priority'] = intval($this->priority);
		} else {
			$page['changefreq'] = null;
			$page['priority'] = null;
		}

		if(!empty($this->id))
			$this->page_model->updateById($this->id, $page);
		else {
			$page['sort'] = $this->page_model->getMinSort() - 1;
			$page['create_datetime'] = $edit_datetime;
			$this->id = $this->page_model->insert($page);
		}

		$page_content = array(
			'id' => $this->id,
			'name' => $this->name,
			'url' => $this->url,
			'title' => $this->title,
			'keywords' => $this->keywords,
			'description' => $this->description,
			'content' => $this->content,
            'use_smarty_in_name' => $this->use_smarty_in_name,
            'use_link_canonical' => $this->use_link_canonical
		);

		$this->page_content_model->insert($page_content, 1);

		$this->response = '/seopage/';
	}

	public function saveAction()
	{
		$this->id = waRequest::post('id', 0, 'int');

		$this->newAction();
	}

	public function toggleStatusAction()
	{
		$this->setJson();

		$id = waRequest::post('id', 0, 'int');
		$status = waRequest::post('status') ? 1 : 0;

		$page_model = new shopSeopagePageModel();
		$rule_model = new shopSeopageRuleModel();

		$page = $page_model->getById($id);
		$rule = $rule_model->getById($page['rule_id']);

		if(!$rule && $status == 1) {
			$this->setError('Правило не найдено. Возможно, оно было удалено', 'no-rule');
			return false;
		}

		$page_model->updateById($id, array(
			'status' => $status
		));
	}

	public function saveSortAction()
	{
		$this->setJson();

		$sort = waRequest::post('sort', array(), 'array_int');

		$page_model = new shopSeopagePageModel();

		foreach($sort as $id => $pos)
			$page_model->updateById($id, array(
				'sort' => $pos
			));
	}

	public function deleteAction()
	{
		$this->setJson();

		$id = waRequest::post('id', 0, 'int');

		$page_model = new shopSeopagePageModel();
		$page_content_model = new shopSeopagePageContentModel();

		$page_model->deleteById($id);
		$page_content_model->deleteById($id);
	}
}
