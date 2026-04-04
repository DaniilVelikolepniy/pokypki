<?php
class shopSetbcPluginBackendSeterrorAction extends waViewAction{
	public function execute(){
	    $post = waRequest::post();
		if(!isset($post['errors'])){
			$errors[] = shopSetbcPluginTextHelper::ERROR_UNKNOWN;
		}else{
			$errors = $post['errors'];
		}
		$this->view->assign('errors', $errors);
	}
}