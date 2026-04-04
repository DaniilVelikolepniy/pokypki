<?php

class shopYmleasyimportPluginBackendCheckstateController extends waJsonController
{
    public function execute()
    {
        $id = waRequest::get('id', 0);
        $model = new shopYmleasyimportYmlModel;
        $yml = $model->getById($id);

        $this->getResponse()->addHeader('Content-type', 'application/json');
		$this->response = array(
          'id' => $id,
          'progress' => $yml['progress'],
          'report' => $yml['report'],
          'ready' => $yml['ready'],
          'xxx' => print_r($yml, true)
		);	
	}
		
}
