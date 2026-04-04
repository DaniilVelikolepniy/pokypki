<?php

class shopSeopagePluginProducts
{
	private $prepared_categories = array();
	private $smart_joins = array();
	private $feature_values_models = array();
	
	public function __construct($page_id)
	{
		if($page_id > 0) {
			$this->page_model = new shopSeopagePageModel();
			$this->page_id = $page_id;
		} else {
			$this->rule_model = new shopSeopageRuleModel();
			$this->rule_id = $page_id * -1;
		}
	}
	
	private function getPage()
	{
		if(!isset($this->page)) {
			$where = 'p.id = ' . intval($this->page_id);
			$pages = $this->page_model->getAvailablePagesJoinConditions($where, 'join');
			
			$this->page = array_shift($pages);
		}
		
		return $this->page;
	}
		
	private function getRule()
	{
		if(!isset($this->rule)) {
			$rule = $this->rule_model->getRuleJoinConditions($this->rule_id);
			
			$this->rule = $rule;
		}
		
		return $this->rule;
	}
	
	private function prepareCategories($category_id, $push_current = true)
	{
		$key = strval($category_id) . '/' . ($push_current ? '1' : '0');
		if(!isset($this->prepared_categories[$key])) {
			if(!isset($this->category_model))
				$this->category_model = new shopCategoryModel();

			if($push_current)
				$categories = array($category_id);
			else
				$categories = array();
			
			$include_sub_categories = $this->category_model->query("SELECT include_sub_categories FROM {$this->category_model->getTableName()} WHERE id = ?", $category_id)->fetchField('include_sub_categories');
			
			if($include_sub_categories) {
				$sub_categories = $this->category_model->query("SELECT id FROM {$this->category_model->getTableName()} WHERE parent_id = ?", $category_id)->fetchAll('id');
				
				if($sub_categories) {
					$sub_categories = array_keys($sub_categories);
					
					foreach($sub_categories as $sub_category_id)
						$categories = array_merge($categories, $this->prepareCategories($sub_category_id));
				}
			}
			
			$this->prepared_categories[$key] = $categories;
		}
		
		return $this->prepared_categories[$key];
	}
	
	public function getCollectionProducts($id) {
		if(!isset($this->collection_products[$id])) {
			if(!isset($this->collection_products_model))
				$this->collection_products_model = new shopSeopageCollectionProductsModel();

			$this->collection_products[$id] = $this->collection_products_model->getProducts($id);
		}
		
		return $this->collection_products[$id];
	}
	
	private function joinFeatures(&$join, $feature)
	{
		$features_id = 'features_' . $feature['id'];
		$feature_id = 'feature_' . $feature['id'];
				
		if(!isset($this->smart_joins[$features_id])) {
			$join .= " LEFT JOIN shop_product_features_selectable AS {$features_id} ON {$features_id}.product_id = p.id";
			$join .= " AND {$features_id}.feature_id = {$feature['id']} ";
			$this->smart_joins[$features_id] = true;
		}
				
		if(!isset($this->smart_joins[$feature_id])) {
			$join .= " LEFT JOIN shop_product_features AS {$feature_id} ON {$feature_id}.product_id = p.id";
			$join .= " AND {$feature_id}.feature_id = {$feature['id']} ";
			$this->smart_joins[$feature_id] = true;
		}
		
		return array(
			'features_id' => $features_id,
			'feature_id' => $feature_id
		);
	}
	
	private function joinWhereFeatureValues(&$join, &$where, $feature_id, $compare, $value)
	{		
		if(!isset($this->feature_values_models[$feature_id])) {
			if(!isset($this->feature_model))
				$this->feature_model = new shopFeatureModel();
			
			$feature_params = $this->feature_model->getById($feature_id);
			$feature_type = $feature_params['type'];
			
			$this->feature_values_models[$feature_id] = $this->feature_model->getValuesModel($feature_type);
		}
		
		$feature_values_table = $this->feature_values_models[$feature_id]->getTableName();
		
		$join_features = $this->joinFeatures($join, array(
			'id' => $feature_id
		));
		$features_id = $join_features['features_id'];
		$feature_id = $join_features['feature_id'];
		
		$features_values_id = $features_id . '_values';
		$feature_values_id = $feature_id . '_values';

		if(!isset($this->smart_joins[$features_values_id])) {
			$join .= " LEFT JOIN {$feature_values_table} AS {$features_values_id} ON ({$features_id}.value_id = {$features_values_id}.id)";
			$this->smart_joins[$features_id . '_values'] = true;
		}
		
		if(!isset($this->smart_joins[$feature_values_id])) {
			$join .= " LEFT JOIN {$feature_values_table} AS {$feature_values_id} ON ({$feature_id}.feature_value_id = {$feature_values_id}.id)";
			$this->smart_joins[$features_id . '_values'] = true;
		}
		
		if($feature_values_table == 'shop_feature_values_double') {
			$user_value_key = 'value';
		} else {
			$user_value_key = 'value_base_unit';
		}
		
		$where .= '(';
		$where .= "({$feature_values_id}.{$user_value_key} IS NULL AND {$features_values_id}.{$user_value_key} {$compare} {$value})";
		$where .= " OR ";
		$where .= "({$feature_values_id}.{$user_value_key} {$compare} {$value} AND {$features_values_id}.{$user_value_key} IS NULL)";
		$where .= ')';
	}
	
	private function addCondition($condition, $i = 0)
	{
		$field = $condition['field'];
		$value = $condition['value'];
		$compare = ifset($value['compare']);
		$condition_value = ifset($value['input']);
		$condition_value = floatval($condition_value);
		
		if(!preg_match('/^-?[0-9]+$/', $condition_value)) {
			$temp_view = wa()->getView();
			try {
				$condition_value = @$temp_view->fetch('string:' . $condition_value);
				$condition_value = intval($condition_value);
			} catch(SmartyCompilerException $e) {
			}
		}
		
		$join = ""; $where = "";
		
		$style = false;
		switch($field) {
			case 'collections.in':
				$user_value = 'p.id';
				$condition_value = $this->getCollectionProducts($value['collections']);
				
				$style = 'in';
				break;
			case 'product.type':
				$condition_value = $value['types'];
				$user_value = 'p.type_id';
				$style = 'compare';
				break;
			case 'product.main_category':
				$condition_value = $value['categories'];
				$user_value = 'p.category_id';
				$style = 'compare';
				break;
			case 'product.in_category':
				$join .= " LEFT JOIN (SELECT product_id, GROUP_CONCAT(category_id) AS ids FROM shop_category_products GROUP BY product_id) AS in_category ON in_category.product_id = p.id";

				$user_value = $this->prepareCategories($value['categories']);
				if(count($user_value) == 1)
					$user_value = array_shift($user_value);
				
				$condition_value = 'in_category.ids';
								
				$style = 'in';
				break;
			case 'product.in_set':
				$user_value = 'p.id';
				$condition_value = shopSeopagePluginSet::getInstance($value['sets'])->getProductIds();

				$style = 'in';
				break;
			case 'product.feature':
				preg_match('/^([0-9]+):(0|1):([a-z\.]+)$/', $value['feature_key'], $feature_params);
				$feature = array(
					'id' => $feature_params[1],
					'is_selectable' => $feature_params[2],
					'type' => $feature_params[3],
				);
								
				$join_features = $this->joinFeatures($join, $feature);
				$features_id = $join_features['features_id'];
				$feature_id = $join_features['feature_id'];
				
				$condition_value = $value['feature_value'];
				if($compare == '!=') {
					$where .= "(";
					$where .= "({$feature_id}.feature_value_id IS NULL AND {$features_id}.value_id IS NULL)";
					$where .= " OR ";
					$where .= "({$feature_id}.feature_value_id IS NULL AND {$features_id}.value_id != {$condition_value})";
					$where .= " OR ";
					$where .= "({$feature_id}.feature_value_id != {$condition_value} AND {$features_id}.value_id IS NULL)";
					$where .= ")";
				} else {
					$where .= "(";
					$where .= "({$feature_id}.feature_value_id IS NULL AND {$features_id}.value_id = {$condition_value})";
					$where .= " OR ";
					$where .= "({$feature_id}.feature_value_id = {$condition_value} AND {$features_id}.value_id IS NULL)";
					$where .= ")";
				}

				break;
			case 'product.feature_value':
				$user_value = $value['features'];
												
				$join_feature_values = $this->joinWhereFeatureValues($join, $where, $user_value, $compare, $condition_value);
				break;
			case 'product.rating':
				$user_value = 'p.rating';
				$style = 'compare';
				break;
			case 'product.status':
				$user_value = 'p.status';
				$style = 'compare';
				break;
			case 'product.create_datetime':
				$user_value = 'p.create_datetime';
				$style = 'compare';
				break;
			case 'product.edit_datetime':
				$user_value = 'p.edit_datetime';
				$style = 'compare';
				break;
			case 'product.skus_count':
				$user_value = 'p.sku_count';
				$style = 'compare';
				break;
			/* case 'product.tags_count':
				$user_value = 'p.tags_count';
				$style = 'compare';
				break; */
			case 'product.price':
				$user_value = 'p.price';
				$style = 'compare';
				break;
			case 'product.compare_price':
				$user_value = 'p.compare_price';
				$style = 'compare';
				break;
			case 'product.min_price':
				$user_value = 'p.min_price';
				$style = 'compare';
				break;
			case 'product.max_price':
				$user_value = 'p.max_price';
				$style = 'compare';
				break;
			case 'product.diff_price':
				$user_value = '(p.compare_price - p.price)';
				$style = 'compare';
				break;
			case 'product.diff_price_percent':
				$user_value = '((p.compare_price - p.price) / p.price)';
				$style = 'compare';
				break;
			default:
				$where .= "1";
				break;
		}
		
		switch($style) {
			case 'compare':
				$where .= $user_value . $compare . "'" . addslashes($condition_value) . "'";
				break;
			case 'in':
				$in = ($compare == '!=' ? ' NOT IN ' : ' IN ');
				
				if(gettype($condition_value) == 'array')
					$condition_value = implode(',', $condition_value);
				
				if(gettype($user_value) == 'string')
					$where .= '(' . $user_value . $in . '(' . $condition_value . '))';
				else {
					$where .= '(0';
					foreach($user_value as $value)
						$where .= ' OR ' . $value . $in . '(' . $condition_value . ')';
					$where .= ')';
				}
				
				break;
		}
		
		return array(
			'join' => $join,
			'where' => $where
		);
	}
	
	private function addConditions(&$join, &$where, $mode, $conditions)
	{
		foreach($conditions as $condition) {
			$where .= " " . $mode . " ";
			
			if($condition['field'] != 'group') {
				$result = $this->addCondition($condition);
				$join .= $result['join'];
				$where .= $result['where'];
			} else {
				$group_conditions = $condition['conditions'];
				$group_mode = $condition['mode'];
				
				$where .= "(";
				$group_where = ($group_mode == 'and' ? 1 : 0);
				$result = $this->addConditions($join, $group_where, $group_mode, $group_conditions);
				$where .= $group_where;
				$where .= ")";
			}
		}
	}
	
	public function findProducts($return_ids = true)
	{
		if(!empty($this->page_id)) {
			$page = $this->getPage();

			if(!$page)
				return false;
			
			$condition_mode = $page['condition_mode'];
			$conditions = $page['conditions'];
		} elseif(!empty($this->rule_id)) {
			$rule = $this->getRule();

			if(!$rule)
				return false;
			
			$condition_mode = $rule['condition_mode'];
			$conditions = $rule['conditions'];
		}
		
		$product_model = new shopProductModel();
		
		if($return_ids === true)
			$fields = 'p.id';
		else
			$fields = $return_ids;
		
		$select = "SELECT {$fields} FROM {$product_model->getTableName()} AS p";
		
		$join = "";
		
		$where = " WHERE (" . ($condition_mode == 'and' ? 1 : 0);
		
		$this->addConditions($join, $where, $condition_mode, $conditions);
		
		$where .= ")";
		
		$sql = $select . $join . $where . " GROUP BY p.id";

		try {
			$product_ids = $product_model->query($sql)->fetchAll($return_ids === true ? 'id' : null);
			
			if($return_ids === true)
				return array_keys($product_ids);
			else
				return $product_ids;
		} catch (waDbException $e) {
			if(waSystemConfig::isDebug())
				waLog::log($e->getMessage(), 'seopage.products.log');
			
			return null;
		}
	}
}
