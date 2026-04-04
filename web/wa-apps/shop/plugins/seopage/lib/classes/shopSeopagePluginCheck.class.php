<?php

class shopSeopagePluginCheck
{
	private $rule_results = array();
	
	public function __construct($product)
	{
		if(gettype($product) == 'integer')
			$product = new shopProduct($product);
		
		$this->product = $product;
	}
	
	public static function compare($compare, $a, $b) {
		switch($compare) {
			case '==':
			case '=':
				$result = $a == $b;
				break;
			case '!=':
				$result = $a != $b;
				break;
			case '>=':
				$result = $a >= $b;
				break;
			case '<=':
				$result = $a <= $b;
				break;
			case '>':
				$result = $a > $b;
				break;
			case '<':
				$result = $a < $b;
				break;
		}
				
		return $result;
	}
	
	public static function compareStrings($compare, $a, $b)
	{
		return self::compare($compare == '!=' ? '!=' : '=', strval($a), strval($b));
	}
	
	private function checkProductCategoriesForParent($category) {
		$add_categories = array();
		
		if($category['parent_id']) {
			$parent = $this->category_model->getById($category['parent_id']);
					
			if(!empty($parent['include_sub_categories']))
				array_push($add_categories, $parent['id']);

			if(!empty($parent['parent_id'])) {
				$add_more_categories = $this->checkProductCategoriesForParent($parent);
				$add_categories = array_merge($add_categories, $add_more_categories);
			}
		}

		return $add_categories;
	}
	
	public function getCollectionProducts($id) {
		if(!isset($this->collection_products[$id])) {
			if(!isset($this->collection_products_model))
				$this->collection_products_model = new shopSeopageCollectionProductsModel();

			$this->collection_products[$id] = $this->collection_products_model->getProducts($id);
		}
		
		return $this->collection_products[$id];
	}
	
	public function getProductCategories()
	{
		if(!isset($this->product_categories)) {
			if(!isset($this->category_model))
				$this->category_model = new shopCategoryModel();
			
			$categories = $this->category_model->query("SELECT p.category_id, c.parent_id FROM shop_category_products AS p LEFT JOIN {$this->category_model->getTableName()} AS c ON c.id = p.category_id WHERE p.product_id = ?", $this->product->id)->fetchAll('category_id');

			$this->product_categories = array_keys($categories);
			
			foreach($categories as $category) {
				if($category['parent_id']) {
					$parent = $this->category_model->getById($category['parent_id']);
					
					if(!empty($parent['include_sub_categories']))
						array_push($this->product_categories, $parent['id']);
					
					foreach($categories as $category) {
						$add_categories = $this->checkProductCategoriesForParent($category);
						$this->product_categories = array_merge($this->product_categories, $add_categories);
					}
					
					
				} else
					continue;
			}
		}

		return $this->product_categories;
	}
	
	public function getProductFeatures()
	{
		if(!isset($this->product_features)) {
			if(!isset($this->feature_model))
				$this->feature_model = new shopFeatureModel();
			if(!isset($this->product_feature_model))
				$this->product_feature_model = new shopProductFeaturesModel();

			$features = array();
			$_features = $this->product_feature_model->getValues($this->product->id);
			foreach($_features as $key => &$feature) {
				$feature_params = $this->feature_model->getByCode($key);
				$feature_id = $feature_params['id'];
				$feature_type = $feature_params['type'];
				$feature_is_selectable = $feature_params['selectable'];
				$feature_is_multiple = $feature_params['multiple'];
				
				$features[$feature_id] = array(
					'type' => $feature_type,
					'selectable' => $feature_is_selectable,
					'multiple' => $feature_is_multiple,
					'value_id' => null,
					'value' => $feature,
				);
				
				if($feature_is_selectable && in_array($feature_type, array('varchar', 'double'))) {
					$values_model = $this->feature_model->getValuesModel($feature_type);
					
					if(gettype($feature) == 'string') {
						$value_params = $values_model->getByField(array(
							'feature_id' => $feature_id,
							'value' => $feature
						));
						$features[$feature_id]['value_id'] = $value_params['id'];
					} else {
						foreach($feature as &$feature_value) {
							if(gettype($feature_value) == 'string') {
								$value_params = $values_model->getByField('value', $feature_value);
								$feature_value = array(
									'value' => $feature_value,
									'value_id' => $value_params['id']
								);
							}
						}
						
						$features[$feature_id]['value'] = $feature;
					}
				}
			}
			
			$this->product_features = $features;
		}

		return $this->product_features;
	}
	
	private function checkCondition($condition)
	{
		$result = 0;
		
		$field = $condition['field'];
		$value = $condition['value'];
		$compare = ifset($value['compare']);
		$condition_value = ifset($value['input']);
		
		if(!preg_match('/^-?[0-9]+$/', $condition_value)) {
			$temp_view = wa()->getView();
			try {
				$condition_value = @$temp_view->fetch('string:' . $condition_value);
				$condition_value = intval($condition_value);
			} catch(SmartyCompilerException $e) {
			}
		}
		
		switch($field) {
			case 'collections.in':
				$condition_value = $this->product->id;
				$user_value = $this->getCollectionProducts($value['collections']);
				$style = 'in_array';
				break;
			case 'product.in_set':
				$condition_value = $this->product->id;
				$user_value = shopSeopagePluginSet::getInstance($value['sets'])->getProductIds();
				$style = 'in_array';
				break;
			case 'product.type':
				$user_value = $this->product->type_id;
				$condition_value = $value['types'];
				$style = 'compare';
				break;
			case 'product.main_category':
				$user_value = $this->product->category_id;
				$condition_value = $value['categories'];
				$style = 'compare';
				break;
			case 'product.in_category':
				$user_value = $this->getProductCategories();
				$condition_value = $value['categories'];

				$style = 'in_array';
				break;
			case 'product.feature':
				$features = $this->getProductFeatures();

				$user_value = false;
				$condition_value = $value['feature_value'];
				
				foreach($features as $id => $feature) {
					if($id == $value['feature_key']) {
						$user_value = 0;
						
						if($feature['multiple']) {
							$user_value = array_keys($feature['value']);
							$style = 'in_array';
						} else {
							$user_value = $feature['value_id'];
							$style = 'compare';
						}
					}
				}

				if($user_value === false)
					$style = 'no';
				
				break;
			case 'product.feature_value':
				$features = $this->getProductFeatures();
				
				$user_value = false;
				
				foreach($features as $id => $feature)
					if($id == $value['features']) {
						$type = preg_replace('/\..*$/', '', $feature['type']);
						
						$user_value = 0;
						
						if($feature['multiple']) {
							if($type == 'double')
								foreach($feature['value'] as $_feature_value)
									$user_value += $_feature_value;
							else {
								foreach($feature['value'] as $_feature_value) {
									$user_value += $_feature_value['value_base_unit'];
								}
							}
						} else {
							if($type == 'double')
								$user_value += $feature['value'];
							else {
								$user_value += $feature['value']['value_base_unit'];
							}
						}
						
						$user_value = intval($user_value);
					}

				if($user_value !== false)
					$style = 'compare';
				else
					$style = 'no';
				
				break;
			case 'product.status':
				$user_value = $this->product->status;
				$style = 'compare';
				break;
			case 'product.create_datetime':
				$user_value = $this->product->create_datetime;
				$style = 'compare_strings';
				break;
			case 'product.edit_datetime':
				$user_value = $this->product->create_datetime;
				$style = 'compare_strings';
				break;
			case 'product.rating':
				$user_value = $this->product->rating;
				$style = 'compare';
				break;
			case 'product.skus_count':
				$user_value = count($this->product->skus);
				$style = 'compare';
				break;
			case 'product.tags_count':
				$user_value = count($this->product->tags);
				$style = 'compare';
				break;
			case 'product.price':
				$user_value = floatval($this->product->price);
				$style = 'compare';
				break;
			case 'product.min_price':
				$user_value = floatval($this->product->min_price);
				$style = 'compare';
				break;
			case 'product.max_price':
				$user_value = floatval($this->product->max_price);
				$style = 'compare';
				break;
			case 'product.compare_price':
				$user_value = floatval($this->product->compare_price);
				$style = 'compare';
				break;
			case 'product.diff_price':
				$user_value = floatval($this->product->compare_price - $this->product->price);
				$style = 'compare';
				break;
			case 'product.diff_price_percent':
				$user_value = floatval($this->product->compare_price - $this->product->price) / $this->product->price;
				$style = 'compare';
				break;
			case 'product.any':
				$style = 'yes';
				break;
		}
		
		switch($style) {
			case 'yes':
				$result = 1;
				break;
			case 'no':
				$result = 0;
				break;
			case 'compare':
				$a = $user_value;
				$b = $condition_value;
				$result = self::compare($compare, $a, $b);
				
				break;
			case 'in_array':
				$result = in_array($condition_value, $user_value) == ($compare == '!=' ? 0 : 1);
			
				break;
			case 'feature':
				$sum = 0;
				break;
		}

		return $result ? 1 : 0;
	}
	
	public function checkConditions($rule_id, $mode, $conditions)
	{
		if(!isset($this->rule_results[$rule_id])) {
			$result = null;
			
			foreach($conditions as $condition) {
				if($condition['field'] != 'group') {
					$check = $this->checkCondition($condition);
					
					if(is_null($result))
						$result = $check;
					else {
						if($mode == 'and')
							$result = $result * $check;
						elseif($mode == 'or')
							$result = $result + $check;
					}
				} else {
					$group_result = null;
					
					$group_id = $condition['value'];
					$group_conditions = $condition['conditions'];
					$group_mode = $condition['mode'];
					
					$check = $this->checkConditions($rule_id . '/' . $group_id, $group_mode, $group_conditions);
					
					if(is_null($group_result))
						$group_result = $check;
					else {
						if($group_mode == 'and')
							$group_result = $group_result * $check;
						elseif($group_mode == 'or')
							$group_result = $group_result + $check;
					}
					
					if(is_null($result))
						$result = $group_result;
					else {
						if($mode == 'and')
							$result = $result * $group_result;
						elseif($mode == 'or')
							$result = $result + $group_result;
					}
				}
			}
			
			$this->rule_results[$rule_id] = $result ? 1 : 0;
		}
		
		return $this->rule_results[$rule_id];
	}
}
