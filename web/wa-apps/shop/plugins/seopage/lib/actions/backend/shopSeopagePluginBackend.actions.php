<?php

class shopSeopagePluginBackendActions extends shopSeopagePluginActions
{
	public function defaultAction()
	{
		$status = waRequest::get('status', -1, 'int');
		
		$page_model = new shopSeopagePageModel();
		
		$page = waRequest::get('page', 1, 'int');
		
		if($page < 1)
			$page = 1;
		
		$rule_id = waRequest::get('rule_id', 0, 'int');
		
		$pages = $page_model->getPages($rule_id ? ($rule_id + 1) : $status);
		$page_model->workupPageRules($pages);
		
		$this->view->assign('pages', $pages);
		$this->view->assign('status', $status);
		$this->view->assign('rule_id', $rule_id);
	}
	
	public function newAction()
	{
		$url = shopSeopagePlugin::getPreviewUrl();

		$this->view->assign('url', $url);
		
		$this->view->assign('form_action', 'new');
	}
	
	public function rulesDialogAction()
	{
		$selected = waRequest::get('selected', 0, 'int');
		
		$page_model = new shopSeopagePageModel();
		$rule_model = new shopSeopageRuleModel();
		$rules = $rule_model->getRules(null, $selected);
		$page_model->workupRules($rules);
		
		$this->view->assign('rules', $rules);
		$this->view->assign('selected', $selected);
	}
	
	public function sortDialogAction()
	{
		$page_model = new shopSeopagePageModel();
		$pages = $page_model->getPages(-1);
		$this->view->assign('pages', $pages);
	}
	
	public function addConditionAction()
	{
		$depth = waRequest::get('depth', 0, 'int');
		$this->view->assign('depth', $depth);
		
		$control_groups = $this->plugin->getControlsInstance()->getAllControlGroups();
		$this->view->assign('control_groups', $control_groups);
	}
	
	public function fieldValuesAction()
	{
		$type = waRequest::get('type');
		
		if(!($values = $this->plugin->getControlsInstance()->getFieldValues($type))) {
			$this->view->display('string:' . 'Тип поля' . ' ' . $type . ' ' . 'не определен');
			return false;
		};
		
		$this->view->assign('type', $type);
		$this->view->assign('id', 'seopage-field-' . md5(microtime()));
		
		$this->view->assign('values', $values);
		$this->view->assign('type', $type);
	}
	
	public function featureValuesAction()
	{
		$this->setJson();
		
		$feature_id = waRequest::get('feature_id');
		
		if(!$feature_id) {
			$this->setError('Выберите характеристику!');
			
			return false;
		}
		
		$model = new shopFeatureModel();
		
		if(!($feature = $model->getById($feature_id))) {
			$this->setError('Характеристика не найдена');
			
			return false;
		}
		
		if($feature['selectable']) {
			$type = preg_replace('/\..*$/', '', $feature['type']);
			
			if(in_array($type, array('color', 'dimension'))) {
				$values_model = shopFeatureModel::getValuesModel($feature['type']);
				$values_params = $values_model->getByField('feature_id', $feature_id, true);
				$values = array();

				switch($type) {
					case 'color':
						foreach($values_params as $value)
							$values[$value['id']] = $value['value'];
						break;
					case 'dimension':
						foreach($values_params as $value) {
							$dimension_value = new shopDimensionValue($value);
							
							$values[$value['id']] = $dimension_value->html;
						}
						
						break;
				}
			} else
				$values = $model->getFeatureValues($feature);

			$this->response = $values;
		}
	}
}