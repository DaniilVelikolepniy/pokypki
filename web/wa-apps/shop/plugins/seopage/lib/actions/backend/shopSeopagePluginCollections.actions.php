<?php

class shopSeopagePluginCollectionsActions extends shopSeopagePluginActions
{
	
	public function defaultAction()
	{
		$collection_model = new shopSeopageCollectionModel();
		$collections = $collection_model->getCollections(true, false);
		
		$this->view->assign('collections', $collections);
	}
	
	public function newAction()
	{
		$form_action = 'create';
		
		$this->view->assign('title', 'Новый список товаров');
		$this->view->assign('form_action', $form_action);
	}
	
	public function editAction()
	{
		$id = waRequest::get('id', 0, 'int');
		
		$error = <<<HTML
<div class="block double-padded align-center blank">
	<br><br><br><br>
	<span class="gray large">
		Список не найден.
	</span>
	<div class="clear-left"></div>
</div>
HTML;
		
		if(empty($id)) {
			$this->setTemplate('string:' . $error);
			return false;
		}
		
		$form_action = 'save';
		
		$this->view->assign('title', 'Редактировать список товаров');
		$this->view->assign('form_action', $form_action);
		
		$collection_model = new shopSeopageCollectionModel();
		$collection = $collection_model->getCollection($id);
		
		if(!$collection) {
			$this->setTemplate('string:' . $error);
			return false;
		}

		$this->view->assign('collection', $collection);
	}
	
	public function createAction()
	{
		$this->setJson();
		
		$name = waRequest::post('name');
		
		if(empty($name)) {
			$this->setError('Укажите название списка');
			return false;
		}
		
		$product_ids = waRequest::post('product_id', array(), 'array_int');
		$hash = waRequest::post('hash', '');
		
		if(count($product_ids) == 0 && !$hash) {
			$this->setError('Выберите хотя бы один товар');
			return false;
		}
		
		if($hash)
			$product_ids = $this->getProductIdsByHash($hash);
		
		if(count($product_ids) > 0) {
			$collection_model = new shopSeopageCollectionModel();
			$collection_products_model = new shopSeopageCollectionProductsModel();
			
			$collection_id = $collection_model->insert(array(
				'name' => $name,
				'hash' => ifempty($hash)
			));
			
			foreach($product_ids as $product_id)
				$collection_products_model->insert(array(
					'collection_id' => $collection_id,
					'product_id' => $product_id
				));
		} else {
			$this->setError('Выберите хотя бы один товар');
			return false;
		}
	}
	
	public function saveAction()
	{
		$this->setJson();
		
		$id = waRequest::post('id', 0, 'int');
		$type = waRequest::get('type');
		
		if(empty($id)) {
			$this->setError('Список не найден');
			return false;
		}
		
		if(empty($type) || !in_array($type, array('main', 'add', 'delete'))) {
			$this->setError('Сохраните список полностью');
			return false;
		}
		
		$collection_model = new shopSeopageCollectionModel();
		$collection_products_model = new shopSeopageCollectionProductsModel();
		
		$collection = $collection_model->getById($id);
		
		if(!$collection) {
			$this->setError('Список не найден');
			return false;
		}
		
		switch($type) {
			case 'main':
				$name = waRequest::post('name');

				if(empty($name)) {
					$this->setError('Укажите название списка');
					return false;
				}

				$product_ids = waRequest::post('product_id', array(), 'array_int');

				if(count($product_ids) == 0) {
					$this->setError('Выберите хотя бы один товар');
					return false;
				}
				
				$collection_model->updateById($id, array(
					'name' => $name,
					'hash' => ''
				));
				
				$collection_products_model->deleteByField('collection_id', $id);
				
				foreach($product_ids as $product_id)
					$collection_products_model->insert(array(
						'collection_id' => $id,
						'product_id' => $product_id
					));
				
				break;
			case 'add':
				$product_id = waRequest::post('product_id', 0, 'int');
				$collection_products_model->insert(array(
					'collection_id' => $id,
					'product_id' => $product_id
				), 1);
				
				break;
			case 'delete':
				$product_id = waRequest::post('product_id', 0, 'int');
				$collection_products_model->deleteByField(array(
					'collection_id' => $id,
					'product_id' => $product_id
				), 1);
				
				break;
		}
	}
	
	public function deleteAction()
	{
		$this->setJson();
		
		$id = waRequest::post('id', 0, 'int');
		
		$collection_model = new shopSeopageCollectionModel();
		$collection_products_model = new shopSeopageCollectionProductsModel();
		
		$collection_products_model->deleteByField('collection_id', $id);
		$collection_model->deleteById($id);
	}
	
	public function dialogError()
	{
		$this->setTemplate('string:Выберите хотя бы один товар.');
		return false;
	}
	
	public function dialogAction()
	{
		$product_ids = waRequest::post('product_id', array(), 'array_int');
		$hash = waRequest::post('hash', '');
		
		if(count($product_ids) == 0 && !$hash)
			return $this->dialogError();
		
		if($hash)
			$product_ids = $this->getProductIdsByHash($hash);
		
		if(count($product_ids) > 0) {
			$this->view->assign('count', count($product_ids));
			$this->view->assign('product_ids', $product_ids);
		} else
			$this->dialogError();
	}
	
	public function getProductIdsByHash($hash)
	{
		$product_ids = array();
			
		$offset = 0;
		$count = 100;
						
		$collection = new shopProductsCollection(urldecode($hash));
		
		$total_count = $collection->count();
		$collection->orderBy('id');
			
		while($offset < $total_count) {
			$products = $collection->getProducts('id', $offset, $count);
			$product_ids = array_merge($product_ids, array_keys($products));
			$offset += count($products);
        }
		
		return $product_ids;
	}
}