<?php

class shopSeopagePageModel extends waModel {

	protected $table = 'shop_seopage_page';
	protected $id = 'id';

	private $rule_conditions = array();

	public function getMinSort()
	{
		return (int) $this->query("SELECT MIN(sort) AS min FROM {$this->getTableName()}")->fetchField('min');
	}

	public function getAvailablePages($where = null, $available = true)
	{
		$sql = "SELECT p.id, p.create_datetime, p.edit_datetime, p.name AS backend_name, p.rule_id, p.status, p.no_mobile, p.sitemap, p.lastmod, p.priority, p.changefreq, c.name, c.url, c.title, c.keywords, c.description, c.content, c.use_smarty_in_name, c.use_link_canonical, r.condition_group_id FROM {$this->getTableName()} AS p LEFT JOIN shop_seopage_page_content AS c ON p.id = c.id LEFT JOIN shop_seopage_rule AS r ON r.id = p.rule_id WHERE 1";

		if($available) {
			if($available === true)
				$sql .= " AND p.status = 1 AND r.condition_group_id IS NOT NULL";
			elseif($available == 'join')
				$sql .= " AND r.condition_group_id IS NOT NULL";
		}

		if(!is_null($where))
			$sql .= " AND (" . $where . ")";

		$sql .= " ORDER BY p.sort ASC";

		return $this->query($sql)->fetchAll();
	}

	public function getAvailablePagesJoinConditions($where = null, $available = true)
	{
		$condition_group_model = new shopSeopageConditionGroupModel();

		$pages = $this->getAvailablePages($where, $available);

		foreach($pages as &$page) {
			if(empty($this->rule_conditions[$page['rule_id']])) {
				$this->rule_conditions[$page['rule_id']] = $condition_group_model->getConditions($page['condition_group_id']);
			}

			if(empty($this->rule_condition_modes[$page['rule_id']])) {
				$this->rule_condition_modes[$page['rule_id']] = $condition_group_model->getMode($page['condition_group_id']);
			}

			$page['condition_mode'] = $this->rule_condition_modes[$page['rule_id']];
			$page['conditions'] = $this->rule_conditions[$page['rule_id']];
		}

		return $pages;
	}

	public function getAvailablePagesJoinProducts($where = null, $product_fields = null)
	{
		$pages = $this->getAvailablePages($where);

		foreach($pages as &$page) {
			if(!isset($this->rule_products[$page['rule_id']])) {
				$products_instance = new shopSeopagePluginProducts($page['id']);
				$this->rule_products[$page['rule_id']] = $products_instance->findProducts($product_fields ? $product_fields : true);
			}

			$page['products'] = $this->rule_products[$page['rule_id']];
		}

		return $pages;
	}

	public function getProductPages($product)
	{
		$check_instance = new shopSeopagePluginCheck($product);

		if(waRequest::isMobile()) {
			$where = 'p.no_mobile = 0';
		} else
			$where = null;

		$pages = $this->getAvailablePagesJoinConditions($where);

		foreach($pages as $key => &$page) {
			$page['check'] = $check_instance->checkConditions($page['rule_id'], $page['condition_mode'], $page['conditions']);

			if(!$page['check'])
				unset($pages[$key]);
		}

		return $pages;
	}

	public function frontendPage($page_url, $product, $preview = false)
	{
		$where = 'c.url = "' . addslashes($page_url) . '"';

		if($preview)
			$pages = $this->getAvailablePages($where, false);
		else
			$pages = $this->getAvailablePagesJoinConditions($where);

		if($pages) {
			$page = array_shift($pages);

			if($preview)
				return $page;

			$check_instance = new shopSeopagePluginCheck($product);
			$check = $check_instance->checkConditions($page['rule_id'], $page['condition_mode'], $page['conditions']);

			return $check ? $page : null;
		} else
			return null;
	}

	public function workupRules(&$rules, $single = false)
	{
		if(empty($rules))
			return false;

		if($single)
			$rules = array(
				$rules
			);

		foreach($rules as &$rule) {
			$rule['pages'] = $this->getByField('rule_id', $rule['id'], true);
		}

		if($single) {
			$rules = $rules[0];
			return $rules;
		}
	}

	public function workupPageRules(&$pages, $single = false)
	{
		if(empty($pages))
			return false;

		if($single)
			$pages = array(
				$pages
			);

		$rule_actions_instance = new shopSeopagePluginRuleActions();
		$rules = array();

		foreach($pages as &$page) {
			if(empty($rules[$page['rule_id']])) {
				$rule_actions_instance->setId($page['rule_id']);
				$output = $rule_actions_instance->returnRun('view');
				$is_rule_found = $rule_actions_instance->isRuleFound();

				$rules[$page['rule_id']] = array(
					'output' => $output,
					'is_rule_found' => $is_rule_found
				);
			}

			$page['rule'] = $rules[$page['rule_id']]['output'];
			$page['rule_not_found'] = !$rules[$page['rule_id']]['is_rule_found'];
		}

		if($single) {
			$pages = $pages[0];
			return $pages;
		}
	}

	public function getPage($id)
	{
		return $this->getPages($id, 'single');
	}

	public function getPages($status = -1, $count = null, $limit = null)
	{
		$sql = "SELECT p.id, p.name AS backend_name, p.rule_id, p.status, p.no_mobile, p.sitemap, p.priority, p.changefreq, p.lastmod, c.name, c.url, c.title, c.keywords, c.description, c.content, c.use_smarty_in_name, c.use_link_canonical FROM {$this->getTableName()} AS p LEFT JOIN shop_seopage_page_content AS c ON p.id = c.id WHERE 1";

		if($count == 'single') {
			$sql .= " AND p.id = " . intval($status);
		} else {
			$status = intval($status);

			if($status != -1) {
				if($status >= 2)
					$sql .= " AND p.rule_id = " . ($status - 1);
				else
					$sql .= " AND p.status = " . $status;
			}

			$sql .= " ORDER BY p.sort ASC";
		}

		$result = $pages = $this->query($sql);

		if($count == 'single')
			$pages = $result->fetchAssoc();
		else
			$pages = $result->fetchAll();

		return $pages;
	}
}
