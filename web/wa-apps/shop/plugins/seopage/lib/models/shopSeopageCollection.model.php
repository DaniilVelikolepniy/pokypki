<?php

class shopSeopageCollectionModel extends waModel {

	protected $table = 'shop_seopage_collection';
	protected $id = 'id';

	public function getCollection($id, $count = true, $products = true)
	{
		return $this->getCollections($count, $products, $this->getById($id));
	}
	
	public function getCollections($count = true, $products = true, $single = false)
	{
		if($single)
			$collections = array($single);
		else
			$collections = $this->query("SELECT * FROM {$this->getTableName()} ORDER BY id DESC")->fetchAll();
		
		if($count || $products) {
			$collection_products_model = new shopSeopageCollectionProductsModel();
			
			foreach($collections as &$collection) {
				if($count)
					$collection['count'] = $collection_products_model->countByField('collection_id', $collection['id']);
				if($products)
					$collection['products'] = $collection_products_model->getByField('collection_id', $collection['id'], true);
			}
		}
		
		if($single)
			return $collections[0];
		else
			return $collections;
	}
}