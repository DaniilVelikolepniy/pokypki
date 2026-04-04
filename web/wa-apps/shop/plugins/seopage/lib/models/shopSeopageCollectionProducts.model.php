<?php

class shopSeopageCollectionProductsModel extends waModel {

	protected $table = 'shop_seopage_collection_products';
	protected $id = 'collection_id';
	
	public function getProducts($id)
	{
		$products = $this->getByField('collection_id', $id, 'product_id');
		
		return array_keys($products);
	}
}