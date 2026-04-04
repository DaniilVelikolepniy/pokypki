<?php

class shopSeopagePluginRuleActions extends shopSeopagePluginActions
{
	private $toggle_page_status_on_delete = true;
	
	private function prepareActions()
	{
		$this->modes = waRequest::request('mode', array(), 'array');
		$this->mode = $this->modes[-1];
		
		$this->conditions = waRequest::request('conditions', array(), 'array');
		$this->group_conditions = waRequest::request('group_conditions', array(), 'array');
		
		$this->controls = $this->plugin->getControlsInstance()->getAllControls();
		
	}
	
	public function setId($id)
	{
		$this->id = intval($id);
	}
	
	public function editAction()
	{
		$this->prepareActions();
		$this->setJson();
		$this->id = waRequest::request('id', 0, 'int');
		
		if(empty($this->id)) {
			$this->setError('Не удалось найти это правило', 'no-id');
			return false;
		}
		
		if(!$this->checkConditions('add'))
			return false;
		
		$this->toggle_page_status_on_delete = false;
		$this->deleteAction();
		$this->newAction();
	}
	
	public function deleteAction()
	{
		$this->setJson();
		
		$id = ifset($this->id, waRequest::get('id', 0, 'int'));
		
		if($this->toggle_page_status_on_delete) {
			$page_model = new shopSeopagePageModel();
			$pages = $page_model->getByField('rule_id', $id, 'id');
			
			$page_model->updateByField('id', array_keys($pages), array(
				'status' => 0
			));
		}
		
		$rule = $this->rule_model->getById($id);
		$condition_group_id = $rule['condition_group_id'];
		
		$this->rule_model->deleteById($id);

		$group = $this->condition_group_model->getById($condition_group_id);
		$condition_ids = explode(',', $group['conditions']);
		
		$this->condition_group_model->deleteById($condition_group_id);
		
		foreach($condition_ids as $condition_id) {
			$condition = $this->condition_model->getById($condition_id);
			if($condition['field'] == 'group') {
				$condition_group_id = $condition['value'];
				
				$group = $this->condition_group_model->getById($condition_group_id);
				$group_condition_ids = explode(',', $group['conditions']);
				
				$this->condition_group_model->deleteById($condition_group_id);
				
				foreach($group_condition_ids as $group_condition_id) {
					$this->condition_model->deleteById($group_condition_id);
				}
			}
			
			$this->condition_model->deleteById($condition_id);
		}
	}
	
	public function newAction()
	{
		$this->prepareActions();
		$this->setJson();

		if(empty($this->conditions)) {
			$this->setError(_wp('Задайте хотя бы одно условие!'), 'at-least-one-condition');
			return false;
		}
		
		if(!$this->checkConditions('add'))
			return false;
		
		foreach($this->conditions as $key => $condition) {
			$control = $condition['control'];
			unset($condition['control']);
			
			if(array_key_exists($control, $this->controls)) {
				$conditions[] = $this->condition_model->insert(array(
					'field' => $control,
					'value' => json_encode($condition)
				));
			} elseif(preg_match('/^group:[0-9]+$/', $control)) {
				preg_match('/^group:([0-9])+$/', $control, $group_matches);
				$group_key = $group_matches[1];
				
				$current_group_conditions = array();
				foreach($this->group_conditions[$group_key] as $group_condition) {
					$group_condition_control = $group_condition['control'];
					unset($group_condition['control']);

					$current_group_conditions[] = $this->condition_model->insert(array(
						'field' => $group_condition_control,
						'value' => json_encode($group_condition)
					));
				}
				
				$group_id = $this->condition_group_model->insert(array(
					'mode' => !empty($this->modes[$group_key]) ? $this->modes[$group_key] : 'and',
					'conditions' => implode(',', $current_group_conditions)
				));
				
				$conditions[] = $this->condition_model->insert(array(
					'field' => 'group',
					'value' => $group_id
				));
			}
		}
		
		$condition_group_id = $this->condition_group_model->insert(array(
			'mode' => $this->mode,
			'conditions' => implode(',', $conditions)
		));
					
		$rule_data = array(
			'condition_group_id' => $condition_group_id,
		);
		
		if(!empty($this->id))
			$rule_data['id'] = $this->id;
		
		$this->id = $this->rule_model->insert($rule_data);
		
		$output = $this->returnRun('view');
		$this->response = array(
			'id' => $this->id,
			'output' => $output
		);
	}
	
	public function isRuleFound()
	{
		return ifset($this->is_rule_found, false);
	}
	
	public function viewAction()
	{
		$id = ifset($this->id, waRequest::get('id', 0, 'int'));
		$view_type = waRequest::get('view_type', 'view');
		
		$rule = $this->rule_model->getRule($id);
		
		if(!$rule) {
			$this->is_rule_found = false;
			$this->setTemplate('string:Правило не найдено. Возможно, оно было удалено.');
			return false;
		} else
			$this->is_rule_found = true;
		
		$this->view->assign('view_type', $view_type);
		
		if(in_array($view_type, array('copy', 'edit'))) {
			$control_groups = $this->plugin->getControlsInstance()->getAllControlGroups();
			$this->view->assign('control_groups', $control_groups);
			if($view_type == 'edit') {
				$page_model = new shopSeopagePageModel();
				$page_model->workupRules($rule, true);
			}
		}
		
		$this->view->assign('rule', $rule);
	}
	
	public function preExecute()
	{
		parent::preExecute();

		$this->condition_model = new shopSeopageConditionModel();
		$this->condition_group_model = new shopSeopageConditionGroupModel();
		$this->rule_model = new shopSeopageRuleModel();
	}
	
	public function parseConditionValues($values) {/////////////////////
		unset($values['control']);
		
		if(array_key_exists('shipping', $values) && !array_key_exists('rates', $values))
			$values['rates'] = '';
		
		return json_encode($values);
	}
	
	public function checkCondition($control_key, $values, $key)
	{
		if(in_array($control_key, array('product.any')))
			return true;
		
		if(array_key_exists($control_key, $this->controls)) {
			$control = $this->controls[$control_key];
			if(gettype($control) == 'array')
				$type = $control['type'];
			else
				$type = 'compare:input';
			
			$types = explode(':', $type);
			
			foreach($types as $type) {
				if(preg_match('/^compare/', $type)) {
					if(!empty($values['compare'])) {
						$value = $values['compare'];
						
						if($type == 'compare')
							$type = 'compare[!=;=;>=;<=;>;<]';
						
						$allowed_values = explode(';', substr($type, strlen('compare') + 1, -1));
						if(!in_array($value, $allowed_values))
							return 'compare-style-is-not-correct:' . $key;
					} else
						return 'field-is-empty:' . $key . ':compare';
				} else {
					if(!empty($values[$type])) {
						$value = $values[$type];

						if($type == 'input') {
							if(!preg_match('/^-?[0-9]*\.?[0-9]+$/', $value)) {
								return 'field-can-only-be-integer:' . $key . ':' . $type;
								/*
								$view = wa()->getView();
								try {
									$view->fetch('string:' . $value);
								} catch(SmartyCompilerException $e) {
									return 'field-can-only-be-integer:' . $key . ':' . $type;
								}
								*/
							}
						}
					} else
						return 'field-is-empty:' . $key . ':' . $type;
				}
			}
			
			return true;
		} else
			return 'control-does-not-exists';
	}
	
	public function checkConditions($type = 'new')
	{
		foreach($this->conditions as $key => $condition) {
			$control = $condition['control'];
			
			if(array_key_exists($control, $this->controls)) {
				$check = $this->checkCondition($control, $condition, $key);
				
				if($check !== true) {
					$this->setError('Некоторые поля заполнены неправильно' . ': ' . $this->getControlTitle($control), $check);
					return false;
				}
			} elseif(preg_match('/^group:(-?[0-9])+$/', $control)) {
				preg_match('/^group:(-?([0-9])+)$/', $control, $group_matches);
				$group_key = $group_matches[1];
				
				if(!empty($this->group_conditions[$group_key])) {
					foreach($this->group_conditions[$group_key] as $group_condition_key => $group_condition) {
						$group_condition_control = $group_condition['control'];
						
						//$check = $this->checkCondition($group_condition_control, $group_condition, $group_key . ($type == 'edit' ? (':' . $group_condition_key) : ''));
						$check = $this->checkCondition($group_condition_control, $group_condition, $group_key);
						
						if($check !== true && $check == 'control-does-not-exists') {
							$this->setError(_wp('Контроллер') . ' ' . $group_condition_control . ' ' . _wp('не существует'), $check);
							return false;
						} elseif($check !== true) {
							$this->setError(_wp('Некоторые поля заполнены неправильно') . ': ' . $this->getControlTitle($group_condition_control), $check);
							return false;
						}
					}
				} else {
					$this->setError(_wp('Внутри группы должно быть хотя бы одно условие'), 'at-least-one-condition:' . $key);
					return false;
				}
			} else {
				$this->setError(_wp('Контроллер') . ' ' . $control . ' ' . _wp('не существует'), 'control-does-not-exists');
				return false;
			}
		}
		
		return true;
	}
	
	public function getControlTitle($control) {
		$control = $this->controls[$control];
		if(gettype($control) == 'array')
			return _wp($control['title']);
		else
			return _wp($control);
	}
}